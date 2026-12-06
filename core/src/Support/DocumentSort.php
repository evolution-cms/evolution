<?php namespace EvolutionCMS\Support;

/**
 * OnDocSort: the documents of a folder got a new order (menuindex), told once per sort.
 * Both writers of an order call it: the sort page (a=56) and a drop in the tree.
 *
 * @since 3.6.0
 */
class DocumentSort
{
    /**
     * @param int $parent the folder sorted, 0 for the root
     * @param array $ids the documents in their new order, as written
     * @param bool $reset every menuindex was set to 0
     */
    public static function announce(int $parent, array $ids, bool $reset = false): void
    {
        $ids = static::documentIds($ids);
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
