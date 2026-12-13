<?php

namespace App\Services;

use App\Models\DailyExpense;
use App\Models\User;
use App\Support\LocationAccess;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DailyExpenseService
{
    public function __construct(
        private readonly ActivityLogger $activityLogger,
    ) {
    }

    /**
     * @param  array{location_id:int, expense_date:string, items: list<array{title:string, amount:float|int|string, notes?:string|null}>}  $data
     * @return Collection<int, DailyExpense>
     */
    public function createMany(array $data, User $actor): Collection
    {
        return DB::transaction(function () use ($data, $actor) {
            $created = collect();

            foreach ($data['items'] as $item) {
                $expense = DailyExpense::query()->create([
                    'location_id' => (int) $data['location_id'],
                    'expense_date' => $data['expense_date'],
                    'title' => trim((string) $item['title']),
                    'amount' => $item['amount'],
                    'notes' => filled($item['notes'] ?? null) ? trim((string) $item['notes']) : null,
                    'created_by' => $actor->id,
                ]);

                $this->activityLogger->log(
                    action: 'expense.created',
                    description: "Recorded daily expense {$expense->title}",
                    subject: $expense,
                    user: $actor,
                    locationId: $expense->location_id,
                    module: 'Expenses',
                );

                $created->push($expense->fresh(['location', 'creator']));
            }

            return $created;
        });
    }

    public function delete(DailyExpense $expense, User $actor): void
    {
        LocationAccess::assertCanAccess($actor, (int) $expense->location_id);

        $expense->delete();

        $this->activityLogger->log(
            action: 'expense.deleted',
            description: "Deleted daily expense {$expense->title}",
            subject: $expense,
            user: $actor,
            locationId: $expense->location_id,
            module: 'Expenses',
        );
    }

    public function totalForDate(string $day, ?User $user = null, ?int $locationId = null): float
    {
        $query = LocationAccess::constrain(DailyExpense::query(), $user)
            ->whereDate('expense_date', $day);

        if ($locationId) {
            $query->where('location_id', $locationId);
        }

        return (float) $query->sum('amount');
    }
}
