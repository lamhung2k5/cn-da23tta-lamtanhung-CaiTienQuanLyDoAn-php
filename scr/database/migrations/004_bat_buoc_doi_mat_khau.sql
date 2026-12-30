-- MariaDB: existing accounts are unaffected until their next leadership reset.
ALTER TABLE nguoi_dung
    ADD COLUMN IF NOT EXISTS bat_buoc_doi_mat_khau TINYINT(1) NOT NULL DEFAULT 0;
