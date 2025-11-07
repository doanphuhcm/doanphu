<?php
require_once __DIR__ . '/includes/db.php';

/**
 * Helper methods for geo/location workflows.
 */
class GeoHelper
{
    /** @var Database */
    protected $db;

    public function __construct(?Database $db = null)
    {
        $this->db = $db ?: new Database();
    }

    /**
     * Record a location snapshot into the vitri table and optionally update account last position.
     */
    public function recordLocation(int $accountId, ?int $jobId, float $lat, float $lng, string $status = 'on', ?string $locationText = null): int
    {
        $timestamp = time();
        $sql = 'INSERT INTO vitri (id_acc, cv_id, lat, lng, location_text, timestamp, status) VALUES (:acc, :cv, :lat, :lng, :text, :ts, :status)';
        $id = $this->db->insert($sql, [
            ':acc'   => $accountId,
            ':cv'    => $jobId,
            ':lat'   => $lat,
            ':lng'   => $lng,
            ':text'  => $locationText,
            ':ts'    => $timestamp,
            ':status'=> $status,
        ]);

        // Update latest position in accounts table for quick lookup.
        $this->db->execute(
            'UPDATE accounts SET last_lat = :lat, last_lng = :lng, last_location_update = :ts WHERE id_acc = :acc',
            [
                ':lat' => $lat,
                ':lng' => $lng,
                ':ts'  => $timestamp,
                ':acc' => $accountId,
            ]
        );

        return $id;
    }

    /**
     * Persist job markers for receive/complete actions.
     */
    public function updateJobMarker(int $jobId, string $column, float $lat, float $lng): void
    {
        if (!in_array($column, ['vitri_nhanviec', 'vitri_hoanthanh'], true)) {
            throw new InvalidArgumentException('Invalid job marker column.');
        }

        $this->db->execute(
            "UPDATE congviec SET {$column} = :value WHERE id_cv = :id",
            [
                ':value' => sprintf('%F,%F', $lat, $lng),
                ':id'    => $jobId,
            ]
        );
    }

    /**
     * Update job status flags.
     */
    public function updateJobStatus(int $jobId, array $data): void
    {
        $set = [];
        $params = [':id' => $jobId];
        foreach ($data as $column => $value) {
            $set[] = sprintf('%s = :%s', $column, $column);
            $params[sprintf(':%s', $column)] = $value;
        }

        if ($set) {
            $sql = 'UPDATE congviec SET ' . implode(', ', $set) . ' WHERE id_cv = :id';
            $this->db->execute($sql, $params);
        }
    }

    /**
     * Register location status (on/off) heartbeat.
     */
    public function registerStatus(int $accountId, string $status): void
    {
        $timestamp = time();
        $this->db->insert(
            'INSERT INTO vitri (id_acc, cv_id, lat, lng, location_text, timestamp, status) VALUES (:acc, NULL, NULL, NULL, NULL, :ts, :status)',
            [
                ':acc'    => $accountId,
                ':ts'     => $timestamp,
                ':status' => $status,
            ]
        );
        $this->db->execute(
            'UPDATE accounts SET last_location_update = :ts WHERE id_acc = :acc',
            [
                ':ts'  => $timestamp,
                ':acc' => $accountId,
            ]
        );
    }

    /**
     * Compute Haversine distance between two coordinates in meters.
     */
    public static function distance(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadius = 6371000; // meters
        $latFrom = deg2rad($lat1);
        $lngFrom = deg2rad($lng1);
        $latTo = deg2rad($lat2);
        $lngTo = deg2rad($lng2);

        $latDelta = $latTo - $latFrom;
        $lngDelta = $lngTo - $lngFrom;

        $angle = 2 * asin(sqrt(pow(sin($latDelta / 2), 2) + cos($latFrom) * cos($latTo) * pow(sin($lngDelta / 2), 2)));
        return $angle * $earthRadius;
    }
}
