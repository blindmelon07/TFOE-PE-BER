<?php

namespace App\Actions\Member;

use RuntimeException;

/**
 * The uploaded import file could not be used at all, so nothing was imported.
 */
class ImportFileException extends RuntimeException {}
