<?php
/**
 * Scheduled task: notify members whose books are due within the next 2 days.
 * Each loan is only ever reminded once (tracked via issues.due_reminder_sent),
 * so this is safe to run as often as you like.
 *
 * The app also runs this opportunistically on every login, so scheduling it
 * is optional — useful if you want reminders to go out even on days nobody
 * logs in. Set up with Windows Task Scheduler, e.g.:
 *   Program:  C:\laragon\bin\php\php-8.2.26-nts-Win32-vs16-x64\php.exe
 *   Arguments: "D:\laragon\www\Library-Management-System\cron\send-due-reminders.php"
 *   Trigger:  Daily
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

$sent = sendDueReminders($pdo);
echo date('Y-m-d H:i:s') . " - Sent $sent due-date reminder(s).\n";
