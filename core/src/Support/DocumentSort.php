<?php namespace EvolutionCMS\Support;

use EvolutionCMS\Models\SiteContent;

/**
 * OnDocSort: the documents of a folder got a new order (menuindex), told once per sort.
 * Both writers of an order call it: the sort page (a=56) and a drop in the tree.
 *
 * @since 3.6.0
 */
class DocumentSort
{
    /** @return list<int> processed children in their saved order */
    public static function save(int $parent, array $ids, bool $reset = false): array
    {
        $ids = static::documentIds($ids);
        if ($ids === []) {
            return [];
        }

        $children = SiteContent::withTrashed()->where('parent', $parent);

        return $children->getConnection()->transaction(function () use ($children, $ids, $reset) {
            $positions = (clone $children)->whereIn('id', $ids)->orderBy('id')
                ->lockForUpdate()->pluck('menuindex', 'id');
            $processed = [];
            foreach ($ids as $position => $id) {
                if (!$positions->has($id)) {
                    continue;
                }

                $menuindex = $reset ? 0 : $position;
                if ((int) $positions[$id] === $menuindex
                    || (clone $children)->whereKey($id)->update(['menuindex' => $menuindex]) > 0) {
                    $processed[] = $id;
                }
            }

            return $children->whereIn('id', $processed)->orderBy('menuindex')->orderBy('id')
                ->pluck('id')->map(static fn ($id) => (int) $id)->all();
        });
    }

    /**
     * @param int $parent the folder sorted, 0 for the root
     * @param list<int> $ids the documents in their saved order
     * @param bool $reset every menuindex was set to 0
     */
    public static function announce(int $parent, array $ids, bool $reset = false): void
    {
        if ($ids === []) {
            return;
        }
        evo()->invokeEvent('OnDocSort', ['parent' => $parent, 'ids' => $ids, 'reset' => $reset]);
    }

    /**
     * @return list<int> positive ids in their order, each once
     */
    public static function documentIds(array $ids): array
    {
        $out = [];
        foreach ($ids as $id) {
            if ((is_int($id) || (is_string($id) && ctype_digit($id))) && (int) $id > 0) {
                $out[(int) $id] = (int) $id;
            }
        }

        return array_values($out);
    }
}
