<?php

namespace App\Policies;

use App\Models\ClipDownload;
use App\Models\User;

class ClipDownloadPolicy
{
    public function view(User $user, ClipDownload $download)
    {
        return $user->id === $download->user_id;
    }

    public function download(User $user, ClipDownload $download)
    {
        if ($user->id !== $download->user_id) {
            return false;
        }

        if (!$download->isReady()) {
            return false;
        }

        if ($download->isExpired()) {
            return false;
        }

        return true;
    }

    public function delete(User $user, ClipDownload $download)
    {
        return $user->id === $download->user_id;
    }
} 