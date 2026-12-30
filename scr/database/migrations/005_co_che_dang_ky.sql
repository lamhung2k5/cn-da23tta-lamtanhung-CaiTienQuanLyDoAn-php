ALTER TABLE dang_ky_de_tai
    ADD COLUMN IF NOT EXISTS co_che_dang_ky VARCHAR(20) NOT NULL DEFAULT 'direct';
-- Legacy pending rows remain pending; classify them without approving or deleting them.
UPDATE dang_ky_de_tai SET co_che_dang_ky='manual' WHERE trang_thai='cho_duyet' AND co_che_dang_ky='direct';
INSERT IGNORE INTO cai_dat (key_name,value,mo_ta) VALUES
('dang_ky_csn_co_che','direct','Cơ chế đăng ký Cơ sở ngành: direct/manual'),
('dang_ky_cn_co_che','direct','Cơ chế đăng ký Chuyên ngành: direct/manual');
