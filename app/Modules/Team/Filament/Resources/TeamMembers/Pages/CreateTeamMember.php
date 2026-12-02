<?php

namespace App\Modules\Team\Filament\Resources\TeamMembers\Pages;

use App\Modules\Team\Filament\Resources\TeamMembers\TeamMemberResource;
use Filament\Resources\Pages\CreateRecord;

class CreateTeamMember extends CreateRecord
{
    protected static string $resource = TeamMemberResource::class;
}
