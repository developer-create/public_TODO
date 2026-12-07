<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class System extends Model
{
    /**
     * In-request and short-TTL cache of all system key/value pairs.
     *
     * @var array|null
     */
    protected static $cachedProperties = null;

    protected const CACHE_KEY = 'app_system_all_properties';

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'system';

    /**
     * Indicates if the model should be timestamped.
     *
     * @var bool
     */
    public $timestamps = false;

    /**
     * The attributes that aren't mass assignable.
     *
     * @var array
     */
    protected $guarded = ['id'];

    /**
     * Load all system properties once per request (backed by short-lived cache).
     *
     * @return array
     */
    protected static function getAllPropertiesCached()
    {
        if (static::$cachedProperties !== null) {
            return static::$cachedProperties;
        }

        static::$cachedProperties = Cache::remember(static::CACHE_KEY, 300, function () {
            return static::query()->pluck('value', 'key')->toArray();
        });

        return static::$cachedProperties;
    }

    /**
     * Clear the cached system properties after writes.
     *
     * @return void
     */
    public static function clearPropertiesCache()
    {
        static::$cachedProperties = null;
        Cache::forget(static::CACHE_KEY);
    }

    /**
     * Return the value of the property
     *
     * @param $key string
     * @return mixed
     */
    public static function getProperty($key)
    {
        $all = static::getAllPropertiesCached();

        return array_key_exists($key, $all) ? $all[$key] : null;
    }

    /**
     * Return the value of the multiple properties
     *
     * @param $keys array
     * @return mixed
     */
    public static function getProperties($keys, $pluck = false)
    {
        if ($pluck == true) {
            $all = static::getAllPropertiesCached();

            return collect(array_intersect_key($all, array_flip((array) $keys)));
        } else {
            return System::whereIn('key', $keys)
                ->get()
                ->toArray();
        }
    }

    /**
     * Return the system default currency details
     *
     * @param void
     * @return object
     */
    public static function getCurrency()
    {
        $c_id = static::getProperty('app_currency_id');

        return Currency::find($c_id);
    }

    /**
     * Set the property
     *
     * @param $key
     * @param $value
     * @return void
     */
    public static function setProperty($key, $value)
    {
        System::where('key', $key)
            ->update(['value' => $value]);

        static::clearPropertiesCache();
    }

    /**
     * Remove the specified property
     *
     * @param $key
     * @return void
     */
    public static function removeProperty($key)
    {
        System::where('key', $key)
            ->delete();

        static::clearPropertiesCache();
    }

    /**
     * Add a new property, if exist update the value
     *
     * @param $key
     * @param $value
     * @return void
     */
    public static function addProperty($key, $value)
    {
        System::updateOrCreate(
            ['key' => $key],
            ['value' => $value]
        );

        static::clearPropertiesCache();
    }
}
