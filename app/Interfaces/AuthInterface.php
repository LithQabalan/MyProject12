<?php

namespace App\Interfaces;

interface AuthInterface
{
    public function createUser(array $data);
    public function findUserByEmail(string $email);
    public function saveOtp(array $data);
    public function getOtpByToken(string $token);
    public function updateUserDeviceToken(int $userId, string $deviceId);
    public function verifyUser(string $email);

   
     public function createTeacher(array $data);
    public function findTeacherByEmail(string $email);
    public function saveOtpTeacher(array $data);
    public function getOtpByTokenTeacher(string $token);
    public function updateUserDeviceTokenTeacher(int $teacherId, string $deviceId);
    public function verifyTeacher(string $email);

    public function AcceptTeacher(int $teacherId);

}
