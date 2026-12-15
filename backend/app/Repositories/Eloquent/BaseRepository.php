<?php

namespace App\Repositories\Eloquent;

use App\Repositories\Contracts\BaseRepositoryInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

abstract class BaseRepository implements BaseRepositoryInterface
{
    protected $model;

    public function __construct(Model $model)
    {
        $this->model = $model;
    }

    public function all()
    {
        return $this->model->all();
    }

    public function find($id)
    {
        return $this->model->findOrFail($id);
    }

    public function create(array $data)
    {
        return $this->model->create($data);
    }

    public function update($id, array $data)
    {
        $record = $this->find($id);
        $record->update($data);

        return $record;
    }

    public function delete($id)
    {
        $record = $this->find($id);

        return $record->delete();
    }

    /**
     * Apply a Unicode-aware case-insensitive substring filter across PostgreSQL and SQLite.
     *
     * @param  Builder<Model>  $query
     */
    protected function applyCaseInsensitiveLike(
        Builder $query,
        string $column,
        string $term,
        string $boolean = 'or',
    ): void {
        if ($query->getConnection()->getDriverName() === 'pgsql') {
            $query->where($column, 'ILIKE', '%'.$term.'%', $boolean);

            return;
        }

        $lower = Str::lower($term);
        $variants = array_values(array_unique([
            $term,
            $lower,
            Str::upper($term),
            Str::title($lower),
        ]));

        $method = $boolean === 'and' ? 'where' : 'orWhere';
        $query->{$method}(function (Builder $nestedQuery) use ($column, $variants): void {
            foreach ($variants as $index => $variant) {
                if ($index === 0) {
                    $nestedQuery->where($column, 'like', '%'.$variant.'%');
                } else {
                    $nestedQuery->orWhere($column, 'like', '%'.$variant.'%');
                }
            }
        });
    }
}
