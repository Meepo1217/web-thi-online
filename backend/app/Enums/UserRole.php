<?php

namespace App\Enums;

enum UserRole: string
{
    case SuperAdmin = 'super-admin';
    case Admin = 'admin';
    case Teacher = 'teacher';
    case Student = 'student';
    case LegacyStudent = 'Thí sinh';
}
