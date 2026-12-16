<?php

declare(strict_types=1);

function translate_db_error(PDOException $failure): UserError
{
    $code = demo_error_code($failure);
    $message = (string) ($failure->errorInfo[2] ?? $failure->getMessage());
    $message = (string) preg_replace('/^(\[[^\]]*\])+\s*/', '', $message);

    if ($code >= 50000 && $code <= 50099) {
        return new UserError($message);
    }

    return new UserError('The database refused the change: ' . $message);
}

function safe_back(string $default = 'home'): string
{
    $back = post_string('back');

    if ($back !== '' && preg_match('/^index\.php\?r=[a-z_]+(&[a-zA-Z0-9_\-=&%.]+)?$/', $back) === 1) {
        return $back;
    }

    return url($default);
}

function redirect_to(string $location): never
{
    header('Location: ' . $location);
    exit;
}

function handle_action(string $action): void
{
    match ($action) {
        'login' => action_login(),
        'submit' => action_submit(),
        'return' => action_return_report(),
        'acknowledge' => action_acknowledge(),
        'docket' => action_docket(),
        'record_activity' => action_record_activity(),
        'correct_activity' => action_correct_activity(),
        'close_case' => action_close_case(),
        default => throw new UserError('Unknown action.'),
    };
}

function action_login(): void
{
    $email = strtolower(post_string('email'));
    $password = $_POST['password'] ?? '';

    if ($email === '' || ! is_string($password) || $password === '') {
        throw new UserError('Enter your email and password.');
    }

    if (! attempt_login($email, $password)) {
        throw new UserError('That email and password do not match an active demo account.');
    }

    $user = current_user();
    flash('ok', 'Signed in as ' . ($user['name'] ?? $email) . ' (' . role_label((string) ($user['role'] ?? '')) . ').');
    redirect('home');
}

function action_submit(): void
{
    $user = require_role('student');
    $userId = (int) $user['id'];

    $priorId = post_int('prior_report_id');
    $narrative = post_string('narrative');
    $incidentDate = post_string('incident_date');
    $incidentPlace = post_string('incident_place');
    $people = post_string('people_involved');
    $signedSize = post_int('signed_size', 51200);
    $supporting = post_int('supporting_count', 0);

    if (mb_strlen($narrative) < 1 || mb_strlen($narrative) > 10000) {
        throw new UserError('The narrative must be between 1 and 10,000 characters.');
    }
    if ($signedSize < 1 || $signedSize > 10485760) {
        throw new UserError('The signed complaint must be between 1 byte and 10 MB.');
    }
    if ($supporting < 0 || $supporting > 4) {
        throw new UserError('Attach between 0 and 4 supporting documents (1 to 5 files in total).');
    }
    if ($incidentDate !== '') {
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $incidentDate);
        if ($parsed === false || $parsed->format('Y-m-d') !== $incidentDate) {
            throw new UserError('The incident date must be a real date.');
        }
    }
    if (mb_strlen($incidentPlace) > 255) {
        throw new UserError('The incident place is limited to 255 characters.');
    }
    if (mb_strlen($people) > 2000) {
        throw new UserError('The people involved are limited to 2,000 characters.');
    }

    if ($priorId > 0) {
        $detail = find_report_detail($priorId);
        if ($detail === null || (int) $detail['id'] < 1) {
            throw new UserError('The report to correct does not exist.');
        }

        $current = find_report($priorId);
        if ($current === null || (int) $current['reporter_user_id'] !== $userId) {
            throw new UserError('That report belongs to another student.');
        }
        if ((string) $current['filing_status'] !== 'returned') {
            throw new UserError('Only a returned report can be corrected and resubmitted.');
        }
    }

    try {
        $row = demo_proc_row('sp_SubmitReport', [
            $userId,
            $narrative,
            $incidentDate !== '' ? $incidentDate : null,
            $incidentPlace !== '' ? $incidentPlace : null,
            $people !== '' ? $people : null,
            $signedSize,
            $supporting,
            $priorId > 0 ? $priorId : null,
        ]);
    } catch (PDOException $failure) {
        throw translate_db_error($failure);
    }

    $reportId = (int) ($row['report_id'] ?? 0);
    $reference = (string) ($row['reference'] ?? '');

    flash('ok', $priorId > 0
        ? "Report {$reference} was corrected and resubmitted for verification."
        : "Report {$reference} was submitted for verification.");

    redirect('report', ['id' => $reportId]);
}

function action_return_report(): void
{
    $user = require_role('officer');
    $reportId = post_int('report_id');
    $reason = post_string('reason');
    $explanation = post_string('explanation');
    $back = safe_back();

    if ($reportId < 1) {
        throw new UserError('No report was chosen.');
    }
    if (! in_array($reason, RETURN_REASONS, true)) {
        throw new UserError('Choose a return reason.');
    }
    if ($reason === 'other' && $explanation === '') {
        throw new UserError('The reason "Other" needs an explanation.');
    }
    if (mb_strlen($explanation) > 2000) {
        throw new UserError('The explanation is limited to 2,000 characters.');
    }

    try {
        $row = demo_proc_row('sp_ReturnReport', [
            (int) $user['id'],
            $reportId,
            $reason,
            $explanation !== '' ? $explanation : null,
            client_ip(),
        ]);
    } catch (PDOException $failure) {
        throw translate_db_error($failure);
    }

    $reference = (string) ($row['reference'] ?? '');

    flash('warn', "Report {$reference} was returned: " . return_reason_label($reason) . '.');
    redirect_to($back);
}

function action_acknowledge(): void
{
    $user = require_role('officer');
    $reportId = post_int('report_id');
    $back = safe_back();

    if ($reportId < 1) {
        throw new UserError('No report was chosen.');
    }

    try {
        $row = demo_proc_row('sp_AcknowledgeReport', [
            (int) $user['id'],
            $reportId,
            client_ip(),
        ]);
    } catch (PDOException $failure) {
        throw translate_db_error($failure);
    }

    $reference = (string) ($row['reference'] ?? '');
    $filedOn = (string) ($row['filed_on'] ?? '');

    flash('ok', "Report {$reference} was acknowledged. Filing date {$filedOn} (university time, UTC+8).");
    redirect_to($back);
}

function action_docket(): void
{
    $user = require_role('officer');
    $reportId = post_int('report_id');
    $type = post_string('type');

    if ($reportId < 1) {
        throw new UserError('No report was chosen.');
    }
    if (! in_array($type, CASE_TYPES, true)) {
        throw new UserError('Choose one of the approved case types.');
    }

    try {
        $row = demo_proc_row('sp_DocketReport', [(int) $user['id'], $reportId, $type]);
    } catch (PDOException $failure) {
        throw translate_db_error($failure);
    }

    $caseId = (int) ($row['case_id'] ?? 0);
    $docket = (string) ($row['docket_number'] ?? '');

    flash('ok', "Case {$docket} was opened and the report linked to it.");
    redirect('case', ['id' => $caseId, 'tab' => 'activities']);
}

function activity_input_from_post(): array
{
    $kind = post_string('kind');
    $title = post_string('title');
    $activityOn = post_string('activity_on');
    $rawTime = post_string('activity_time');
    $status = post_string('status');
    $resultNotes = post_string('result_notes');
    $peopleNote = post_string('people_note');

    if (! in_array($kind, ACTIVITY_KINDS, true)) {
        throw new UserError('Choose an activity kind.');
    }
    if ($title === '' || mb_strlen($title) > 160) {
        throw new UserError('The title is required and limited to 160 characters.');
    }

    $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $activityOn);
    if ($parsed === false || $parsed->format('Y-m-d') !== $activityOn) {
        throw new UserError('The activity date must be a real date.');
    }

    $time = null;
    if ($rawTime !== '') {
        $timeParsed = DateTimeImmutable::createFromFormat('!H:i', $rawTime);
        if ($timeParsed === false) {
            throw new UserError('The activity time must be a time of day.');
        }
        $time = $timeParsed->format('H:i:s');
    }

    if (! in_array($status, ACTIVITY_STATUSES, true)) {
        throw new UserError('Choose an activity status.');
    }
    if ($status === 'held' && $activityOn > demo_now()->format('Y-m-d')) {
        throw new UserError('An activity dated in the future cannot be marked as held.');
    }
    if (mb_strlen($resultNotes) > 2000) {
        throw new UserError('The result notes are limited to 2,000 characters.');
    }
    if (mb_strlen($peopleNote) > 500) {
        throw new UserError('The people note is limited to 500 characters.');
    }

    return [
        'kind' => $kind,
        'title' => $title,
        'activity_on' => $activityOn,
        'activity_time' => $time,
        'status' => $status,
        'result_notes' => $resultNotes !== '' ? $resultNotes : null,
        'people_note' => $peopleNote !== '' ? $peopleNote : null,
    ];
}

function action_record_activity(): void
{
    $user = require_role('officer');
    $caseId = post_int('case_file_id');
    $input = activity_input_from_post();

    if ($caseId < 1 || find_case($caseId) === null) {
        throw new UserError('The case does not exist.');
    }

    try {
        demo_proc_row('sp_RecordActivity', [
            (int) $user['id'],
            $caseId,
            $input['kind'],
            $input['title'],
            $input['activity_on'],
            $input['activity_time'],
            $input['status'],
            $input['result_notes'],
            $input['people_note'],
            client_ip(),
        ]);
    } catch (PDOException $failure) {
        throw translate_db_error($failure);
    }

    flash('ok', 'Activity recorded: ' . $input['title'] . '.');
    redirect('case', ['id' => $caseId, 'tab' => 'activities']);
}

function action_close_case(): void
{
    $user = require_role('officer');
    $caseId = post_int('case_file_id');
    $outcome = post_string('outcome');
    $notes = post_string('outcome_notes');

    if ($caseId < 1 || find_case($caseId) === null) {
        throw new UserError('The case does not exist.');
    }
    if (! in_array($outcome, CASE_OUTCOMES, true)) {
        throw new UserError('Choose one of the approved outcomes.');
    }
    if ($notes === '') {
        throw new UserError('Outcome notes are required; the complainant will read them.');
    }
    if (mb_strlen($notes) > 2000) {
        throw new UserError('The outcome notes are limited to 2,000 characters.');
    }

    try {
        $row = demo_proc_row('sp_CloseCase', [
            (int) $user['id'],
            $caseId,
            $outcome,
            $notes,
            client_ip(),
        ]);
    } catch (PDOException $failure) {
        throw translate_db_error($failure);
    }

    $docket = (string) ($row['docket_number'] ?? '');

    flash('ok', "Case {$docket} was closed as " . strtolower(case_outcome_label($outcome)) . '.');
    redirect('case', ['id' => $caseId]);
}

function action_correct_activity(): void
{
    $user = require_role('officer');
    $activityId = post_int('activity_id');
    $reason = post_string('void_reason');

    if ($activityId < 1) {
        throw new UserError('No activity was chosen.');
    }
    if ($reason === '') {
        throw new UserError('A correction needs a reason, which is kept on the voided entry.');
    }
    if (mb_strlen($reason) > 2000) {
        throw new UserError('The correction reason is limited to 2,000 characters.');
    }

    $input = activity_input_from_post();

    try {
        $row = demo_proc_row('sp_CorrectActivity', [
            (int) $user['id'],
            $activityId,
            $reason,
            $input['kind'],
            $input['title'],
            $input['activity_on'],
            $input['activity_time'],
            $input['status'],
            $input['result_notes'],
            $input['people_note'],
            client_ip(),
        ]);
    } catch (PDOException $failure) {
        throw translate_db_error($failure);
    }

    $caseId = (int) ($row['case_file_id'] ?? 0);

    flash('warn', 'The previous activity was voided and its replacement recorded.');
    redirect('case', ['id' => $caseId, 'tab' => 'activities']);
}
