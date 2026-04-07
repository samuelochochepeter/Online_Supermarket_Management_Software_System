<?php
$newPassword = 'samuel082456'; // Your new admin password
$hashed = password_hash($newPassword, PASSWORD_DEFAULT);
echo $hashed;
