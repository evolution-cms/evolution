<?php namespace EvolutionCMS\Traits\Models;

use Illuminate\Support\Carbon;

trait TimeMutator
{
    protected function convertTimestamp($value) :? Carbon
    {
        if (empty($value)) {
            return null;
        }

        // UTC + a numeric server_offset_time, or the site timezone when the offset is automatic (0)
        $out = $this->asDateTime($value)
            ->setTimezone(evo()->timestampTimezone())
            ->addSeconds(evo()->getConfig('server_offset_time'));

        $out::setToStringFormat(evo()->normalizeFormat());

        return $out;
    }
}
