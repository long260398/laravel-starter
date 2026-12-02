<?php

namespace App\Modules\Team\Filament\Resources\TeamMembers;

use App\Enums\NavigationGroup;
use App\Modules\Team\Filament\Resources\TeamMembers\Pages\CreateTeamMember;
use App\Modules\Team\Filament\Resources\TeamMembers\Pages\EditTeamMember;
use App\Modules\Team\Filament\Resources\TeamMembers\Pages\ListTeamMembers;
use App\Modules\Team\Filament\Resources\TeamMembers\Schemas\TeamMemberForm;
use App\Modules\Team\Filament\Resources\TeamMembers\Tables\TeamMembersTable;
use App\Modules\Team\Models\TeamMember;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

class TeamMemberResource extends Resource
{
    protected static ?string $model = TeamMember::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?string $recordTitleAttribute = 'name';

    protected static bool $hasTitleCaseModelLabel = false;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Content;

    public static function getModelLabel(): string
    {
        return 'Thành viên';
    }

    public static function getPluralModelLabel(): string
    {
        return 'Thành viên';
    }

    public static function getNavigationLabel(): string
    {
        return 'Đội ngũ';
    }

    public static function form(Schema $schema): Schema
    {
        return TeamMemberForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TeamMembersTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTeamMembers::route('/'),
            'create' => CreateTeamMember::route('/create'),
            'edit' => EditTeamMember::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }
}
