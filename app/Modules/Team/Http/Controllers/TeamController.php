<?php

namespace App\Modules\Team\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Team\Models\TeamMember;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class TeamController extends Controller
{
    public function index(): View
    {
        $members = TeamMember::query()->published()->orderBy('sort_order')->get();

        return view('team::index', [
            'groups' => $this->groupByDepartment($members),
        ]);
    }

    public function show(string $slug): View
    {
        $member = TeamMember::query()->published()->where('slug', $slug)->firstOrFail();

        return view('team::show', [
            'member' => $member,
        ]);
    }

    /**
     * Gom nhóm thành viên (đã sắp theo sort_order) theo `department`, so sánh
     * không phân biệt hoa/thường. Nhãn nhóm = cách viết gốc của thành viên có
     * sort_order nhỏ nhất trong nhóm; thứ tự nhóm = sort_order nhỏ nhất của
     * nhóm. Không ai có department → 1 nhóm duy nhất, label null (danh sách
     * phẳng, không tiêu đề).
     *
     * @param  EloquentCollection<int, TeamMember>  $members
     * @return Collection<int, array{label: ?string, members: EloquentCollection<int, TeamMember>}>
     */
    private function groupByDepartment(EloquentCollection $members): Collection
    {
        $hasAnyDepartment = $members->contains(fn (TeamMember $member): bool => filled($member->department));

        if (! $hasAnyDepartment) {
            return collect([['label' => null, 'members' => $members]]);
        }

        return $members
            ->groupBy(fn (TeamMember $member): string => Str::lower(trim((string) $member->department)))
            ->map(function (EloquentCollection $group): array {
                $label = $group->first()->department;

                return [
                    'label' => filled($label) ? $label : null,
                    'members' => $group,
                    'order' => $group->min('sort_order'),
                ];
            })
            ->sortBy('order')
            ->values();
    }
}
