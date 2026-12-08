<?php
/**
 * /api/employee/attendance.php
 * GET: Today's status and personal attendance history.
 * POST: Daily Check-In and Check-Out actions.
 */

require_once __DIR__ . '/../../includes/auth.php';

$user = require_api_auth('employee');
require_api_csrf();

$employeeId = (int) ($user['employee_id'] ?? 0);
if ($employeeId <= 0) {
    json_response(false, 'Employee profile not found.', [], 404);
}

$pdo = get_db();
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$today = date('Y-m-d');

if ($method === 'GET') {
    $fromDate = clean_string($_GET['from_date'] ?? '');
    $toDate = clean_string($_GET['to_date'] ?? '');
    $status = clean_string($_GET['status'] ?? '');
    $page = max(1, (int) ($_GET['page'] ?? 1));
    $limit = min(50, max(1, (int) ($_GET['limit'] ?? 10)));
    $offset = ($page - 1) * $limit;

    $todayStmt = $pdo->prepare(
        'SELECT id, attendance_date, check_in_time, check_out_time, status
         FROM attendance
         WHERE employee_id = ? AND attendance_date = ? LIMIT 1'
    );
    $todayStmt->execute([$employeeId, $today]);
    $todayRecord = $todayStmt->fetch() ?: null;

    $where = ['employee_id = ?'];
    $params = [$employeeId];

    if ($fromDate !== '' && validate_date($fromDate)) {
        $where[] = 'attendance_date >= ?';
        $params[] = $fromDate;
    }
    if ($toDate !== '' && validate_date($toDate)) {
        $where[] = 'attendance_date <= ?';
        $params[] = $toDate;
    }
    if (in_array($status, ['Present', 'Late', 'Absent'], true)) {
        $where[] = 'status = ?';
        $params[] = $status;
    }

    $whereSql = 'WHERE ' . implode(' AND ', $where);

    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM attendance {$whereSql}");
    $countStmt->execute($params);
    $total = (int) $countStmt->fetchColumn();

    $listStmt = $pdo->prepare(
        "SELECT id, attendance_date, check_in_time, check_out_time, status
         FROM attendance
         {$whereSql}
         ORDER BY attendance_date DESC
         LIMIT {$limit} OFFSET {$offset}"
    );
    $listStmt->execute($params);
    $records = $listStmt->fetchAll();

    $sumStmt = $pdo->prepare(
        "SELECT
            COUNT(*) AS total_days,
            SUM(CASE WHEN status = 'Present' THEN 1 ELSE 0 END) AS present_days,
            SUM(CASE WHEN status = 'Late' THEN 1 ELSE 0 END) AS late_days,
            SUM(CASE WHEN status = 'Absent' THEN 1 ELSE 0 END) AS absent_days
         FROM attendance
         WHERE employee_id = ?"
    );
    $sumStmt->execute([$employeeId]);
    $summary = $sumStmt->fetch() ?: [];

    json_response(true, 'Attendance history loaded.', [
        'today' => $todayRecord,
        'records' => $records,
        'summary' => [
            'total_days' => (int) ($summary['total_days'] ?? 0),
            'present_days' => (int) ($summary['present_days'] ?? 0),
            'late_days' => (int) ($summary['late_days'] ?? 0),
            'absent_days' => (int) ($summary['absent_days'] ?? 0),
        ],
        'pagination' => [
            'page' => $page,
            'limit' => $limit,
            'total' => $total,
            'total_pages' => max(1, (int) ceil($total / $limit)),
        ],
    ]);
}

if ($method === 'POST') {
    $input = get_json_input();
    $action = clean_string($input['action'] ?? '');

    if (!in_array($action, ['check_in', 'check_out'], true)) {
        json_response(false, 'Invalid attendance action.', [], 422);
    }

    $now = date('Y-m-d H:i:s');

    $existingStmt = $pdo->prepare(
        'SELECT * FROM attendance WHERE employee_id = ? AND attendance_date = ? LIMIT 1'
    );
    $existingStmt->execute([$employeeId, $today]);
    $existing = $existingStmt->fetch();

    if ($action === 'check_in') {
        if ($existing && $existing['check_in_time'] !== null) {
            json_response(false, 'You have already checked in today.', [], 409);
        }

        $status = determine_attendance_status($now);

        try {
            $pdo->beginTransaction();

            if ($existing) {
                $upd = $pdo->prepare(
                    'UPDATE attendance SET check_in_time = ?, status = ? WHERE id = ?'
                );
                $upd->execute([$now, $status, (int) $existing['id']]);
            } else {
                $ins = $pdo->prepare(
                    'INSERT INTO attendance (employee_id, attendance_date, check_in_time, status)
                     VALUES (?, ?, ?, ?)'
                );
                $ins->execute([$employeeId, $today, $now, $status]);
            }

            log_activity(
                $pdo,
                (int) $user['id'],
                $employeeId,
                'attendance_check_in',
                "{$user['full_name']} checked in at " . date('h:i A', strtotime($now)) . " ({$status})."
            );

            $pdo->commit();

            json_response(true, "Check-in recorded at " . date('h:i A', strtotime($now)) . " ({$status}).", [
                'status' => $status,
                'check_in_time' => $now,
            ]);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            json_response(false, 'Failed to record check-in.', [], 500);
        }
    }

    // Check-out
    if (!$existing || $existing['check_in_time'] === null) {
        json_response(false, 'You must check in before checking out.', [], 422);
    }
    if ($existing['check_out_time'] !== null) {
        json_response(false, 'You have already checked out today.', [], 409);
    }

    try {
        $pdo->beginTransaction();

        $upd = $pdo->prepare('UPDATE attendance SET check_out_time = ? WHERE id = ?');
        $upd->execute([$now, (int) $existing['id']]);

        log_activity(
            $pdo,
            (int) $user['id'],
            $employeeId,
            'attendance_check_out',
            "{$user['full_name']} checked out at " . date('h:i A', strtotime($now)) . '.'
        );

        $pdo->commit();

        json_response(true, 'Check-out recorded at ' . date('h:i A', strtotime($now)) . '.', [
            'check_out_time' => $now,
        ]);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        json_response(false, 'Failed to record check-out.', [], 500);
    }
}

json_response(false, 'Method not allowed.', [], 405);
