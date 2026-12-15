<?php namespace EvolutionCMS\Models;

use DateTimeInterface;
use Illuminate\Database\Eloquent;
use Illuminate\Support\Carbon;
use EvolutionCMS\Traits;
use EvolutionCMS\Support\SiteTimezone;

/**
 * EvolutionCMS\Models\EventLog
 *
 * @property int $id
 * @property int $eventid
 * @property int $createdon
 * @property int $type
 * @property int $user
 * @property int $usertype
 * @property string $source
 * @property string $description
 *
 * BelongsTo
 * @property null|ManagerUser $mgruser
 * @property null|User $webuser
 *
 * Virtual
 * @property-read \Carbon\Carbon $created_at
 *
 * @mixin \Eloquent
 */
class EventLog extends Eloquent\Model
{
    use Traits\Models\ManagerActions,
        Traits\Models\TimeMutator;

	protected $table = 'event_log';

    const CREATED_AT = 'createdon';
    const UPDATED_AT = null;
    protected $dateFormat = 'U';

	protected $casts = [
		'eventid' => 'int',
		'type' => 'int',
		'user' => 'int',
		'usertype' => 'int'
	];

	protected $fillable = [
		'eventid',
		'type',
		'user',
		'usertype',
		'source',
		'description'
	];

    public const TYPE_INFORMATION = 1;
    public const TYPE_WARNING = 2;
    public const TYPE_ERROR = 3;
    public const TYPE_MAIL_SENT = 4;

    public const MAIL_SENT_SOURCE_FALLBACK = 'Mailer';
    public const SOURCE_DISPLAY_LIMIT = 50;

    private const MAIL_BODY_MARKER = '<!-- EvolutionCMS mail body: ';

    public const USER_MGR = 0;
    public const USER_WEB = 1;

    public function isInformationType() : bool
    {
        return $this->type === static::TYPE_INFORMATION;
    }

    public function isWarningType() : bool
    {
        return $this->type === static::TYPE_WARNING;
    }

    public function isErrorType() : bool
    {
        return $this->type === static::TYPE_ERROR;
    }

    /**
     * Determine whether the event confirms that a mail transport accepted a message.
     *
     * @since 3.5.8
     */
    public function isMailSentType(): bool
    {
        return $this->type === static::TYPE_MAIL_SENT;
    }

    /**
     * Prepare a mail subject for storage in the Event Log source field.
     *
     * @since 3.5.8
     */
    public static function mailSentListSource(string $subject): string
    {
        $subject = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $subject);
        if (!is_string($subject)) {
            return static::MAIL_SENT_SOURCE_FALLBACK;
        }

        $subject = preg_replace('/\s+/u', ' ', trim($subject));
        if (!is_string($subject) || $subject === '') {
            return static::MAIL_SENT_SOURCE_FALLBACK;
        }

        if (extension_loaded('mbstring')) {
            if (mb_strlen($subject, 'UTF-8') <= static::SOURCE_DISPLAY_LIMIT) {
                return $subject;
            }

            return mb_substr($subject, 0, static::SOURCE_DISPLAY_LIMIT - 3, 'UTF-8') . '...';
        }

        if (strlen($subject) <= static::SOURCE_DISPLAY_LIMIT) {
            return $subject;
        }

        return substr($subject, 0, static::SOURCE_DISPLAY_LIMIT - 3) . '...';
    }

    /**
     * Append the successful message body in a format safe for the event description.
     *
     * @param string $description Existing event description.
     * @param string $body Exact mail body accepted by the transport.
     * @return string Description with the encoded mail body.
     *
     * @since 3.5.8
     */
    public static function appendMailBody(string $description, string $body): string
    {
        return $description . "\n" . static::MAIL_BODY_MARKER . base64_encode($body) . ' -->';
    }

    /**
     * Return the encoded body for a successful mail event when present.
     *
     * @return string|null Exact accepted mail body or null for legacy/non-mail events.
     *
     * @since 3.5.8
     */
    public function mailBody(): ?string
    {
        if (!$this->isMailSentType()) {
            return null;
        }

        $description = (string)$this->getRawOriginal('description');
        $markerPosition = strrpos($description, static::MAIL_BODY_MARKER);
        if ($markerPosition === false) {
            return null;
        }

        $encodedBody = substr($description, $markerPosition + strlen(static::MAIL_BODY_MARKER));
        if (!is_string($encodedBody) || !str_ends_with($encodedBody, ' -->')) {
            return null;
        }

        $body = base64_decode(substr($encodedBody, 0, -4), true);

        return is_string($body) ? $body : null;
    }

    /**
     * Return the stored description without the encoded mail body marker.
     *
     * The marker is an HTML comment, so it used to stay invisible only because the view printed
     * the description unescaped. Any escaping sink has to drop it explicitly, otherwise the
     * base64 payload becomes visible text.
     *
     * @since 3.5.8
     */
    public function visibleDescription(): string
    {
        $description = (string)$this->getRawOriginal('description');
        $markerPosition = strrpos($description, static::MAIL_BODY_MARKER);

        if ($markerPosition === false) {
            return $description;
        }

        return rtrim(substr($description, 0, $markerPosition), "\r\n");
    }

    /**
     * Render the event description as markup that is safe to print with `{{ }}`.
     *
     * Descriptions are written by logEvent() and therefore contain whatever a plugin, a snippet,
     * a failing query or an unauthenticated visitor put into the logged message. They are also
     * full HTML documents in practice: ExceptionHandler stores a complete error report with
     * headings, styled `<pre>` blocks and MakeTable grids that carry `class` and `width`.
     *
     * That rules out plain escaping - it would turn the report into visible source code - and it
     * rules out the attribute-free allow list of safe_html() for the same reason. The value is
     * therefore rebuilt by sanitize_rich_html(), which keeps the presentation attributes and
     * removes only what can execute or fetch something.
     *
     * Sanitising happens on read, not only in logEvent(), because rows written before this fix
     * already carry stored payloads.
     *
     * @since 3.5.8
     */
    public function descriptionHtml(): \Illuminate\Support\HtmlString
    {
        return sanitize_rich_html($this->visibleDescription());
    }

    /**
     * Safely present a selected source alias in the legacy Event Viewer DataGrid.
     *
     * Every row is escaped: the DataGrid prints the value into its row template as-is, and a source
     * can carry request data (the error handler appends the PHP message, which may quote the input
     * that triggered it), so a guest could otherwise plant markup in the administrators' list.
     *
     * A source is plain text, but some writers (and rows stored before this change) hold it
     * entity-encoded, so entities are decoded before the single encoding for output: "2>1" and
     * "2&gt;1" both read "2>1", never "&gt;".
     *
     * @since 3.5.8
     */
    public function getListSourceAttribute(?string $source): string
    {
        $source = (string)$source;
        if ($this->isMailSentType()) {
            $source = trim($source);
            if ($source === '') {
                $source = static::MAIL_SENT_SOURCE_FALLBACK;
            }
        }

        return htmlspecialchars(
            html_entity_decode($source, ENT_QUOTES | ENT_HTML5, 'UTF-8'),
            ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5,
            'UTF-8'
        );
    }

    /**
     * Format the stored legacy event timestamp in the given timezone.
     *
     * Event timestamps include server_offset_time when they are written, so presentation must not
     * add it a second time: callers pass Core::timestampTimezone() (UTC for a numeric offset).
     *
     * @since 3.5.8
     */
    public static function formatStoredTimestamp(
        int|string|DateTimeInterface|null $timestamp,
        ?string $timezone,
        string $format
    ): string {
        if ($timestamp instanceof DateTimeInterface) {
            $timestamp = $timestamp->getTimestamp();
        } elseif (is_string($timestamp)) {
            $timestamp = trim($timestamp);
            if ($timestamp === '' || !ctype_digit($timestamp)) {
                return '-';
            }
        }

        if (empty($timestamp)) {
            return '-';
        }

        return Carbon::createFromTimestamp(
            (int)$timestamp,
            SiteTimezone::resolve($timezone)
        )->format($format);
    }

    /**
     * Present a selected timestamp alias in the Event Viewer DataGrid.
     *
     * @since 3.5.8
     */
    public function getListCreatedAtAttribute(int|string|null $timestamp): string
    {
        return static::formatStoredTimestamp(
            $timestamp,
            evo()->timestampTimezone(),
            evo()->normalizeFormat()
        );
    }

    /**
     * Escape an authenticated username selected for Event Viewer presentation.
     *
     * An empty result is intentionally left for the view's localized System fallback.
     *
     * @since 3.5.8
     */
    public function getListUsernameAttribute(?string $username): string
    {
        $username = trim((string)$username);

        return $username === ''
            ? ''
            : htmlspecialchars($username, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
    }

    public function getCreatedAtAttribute()
    {
        return $this->convertTimestamp($this->createdon);
    }

    public function getUser()
    {
        $out = null;
        switch ($this->usertype) {
            case static::USER_WEB:
                $out = $this->webuser;
                break;
            case static::USER_MGR:
                $out = $this->mgruser;
                break;
        }
        return $out;
    }

    public function webuser() : Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'user', 'id');
    }

    public function mgruser() : Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'user', 'id');
    }
}
