<?php
require __DIR__ . '/../app/bootstrap.php';
if (current_staff()) { audit('staff.logout', 'staff_user', $_SESSION['staff_id']); }
logout_all(); session_start(); flash('success', 'Signed out.'); redirect('admin/login.php');
