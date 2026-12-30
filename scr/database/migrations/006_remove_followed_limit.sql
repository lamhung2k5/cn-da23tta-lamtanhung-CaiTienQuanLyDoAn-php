-- Remove the obsolete saved-topic quantity setting; keep all saved rows and registration policies.
DELETE FROM cai_dat WHERE key_name='gioi_han_de_tai_quan_tam';
