<?php
require __DIR__ . '/../app/bootstrap.php';
if (current_student()) { audit('student.logout', 'student', $_SESSION['student_id']); }
logout_all();
session_start();
flash('success', 'You have been signed out.');
redirect('portal/index.php');
