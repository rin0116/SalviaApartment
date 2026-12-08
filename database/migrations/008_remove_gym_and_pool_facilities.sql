DELETE FROM facilities
WHERE name IN ('Gym', 'Swimming Pool')
  AND NOT EXISTS (
    SELECT 1
    FROM facility_bookings fb
    WHERE fb.facility_id = facilities.id
  );
