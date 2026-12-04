<?php

namespace App\Models;

/** A user strike stored in the shared admin violations archive. */
class UserViolation extends Violation
{
    protected $table = 'violations';
}
