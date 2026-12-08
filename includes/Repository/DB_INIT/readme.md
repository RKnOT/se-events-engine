DESCRIBE wp_se_event_recurrences;


recurrence_month_positions

ALTER TABLE wp_se_event_recurrences
ADD COLUMN recurrence_month_positions VARCHAR(20) NULL;

ALTER TABLE wp_se_event_recurrences
DROP COLUMN recurrence_month_positions;