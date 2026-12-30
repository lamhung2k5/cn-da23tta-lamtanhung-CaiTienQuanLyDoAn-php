from pathlib import Path
from zipfile import ZipFile, ZIP_DEFLATED
from xml.sax.saxutils import escape
import csv, io
base=Path('tests/account-import/fixtures')
def csvfile(name,rows):
 with (base/name).open('w',encoding='utf-8-sig',newline='') as f:csv.writer(f).writerows(rows)
h=['email','ho_ten','mat_khau','ma_sinh_vien','lop']
csvfile('students.csv',[h,['import-sv1@example.test','Sinh viên nhập A','ImportFixture!234','001IMPORT','CNTT26'],['import-sv2@example.test','Sinh viên nhập B','ImportFixture!456','002IMPORT','CNTT26']])
csvfile('errors.csv',[h,['duplicate@example.test','=HYPERLINK(1)','ImportFixture!234','DUP_IMPORT','CNTT26'],['duplicate@example.test','Trùng email','x','DUP_IMPORT','CNTT26']])
csvfile('rollback.csv',[h,['rollback-first@example.test','Dòng thứ nhất','ImportFixture!234','OK_IMPORT_FIRST','CNTT26'],['rollback-second@example.test','Dòng thứ hai','ImportFixture!234','FAIL_IMPORT_SECOND','CNTT26']])
csvfile('wrong-role.csv',[h+['vai_tro'],['role-import@example.test','Sai vai trò','ImportFixture!234','WRONG_ROLE','CNTT26','lanh_dao']])
csvfile('page.csv',[h]+[[f'page-{i}@example.test',f'Sinh viên {i}','x',f'PAGE_{i}','CNTT26'] for i in range(12)])
csvfile('many.csv',[h]+[[f'many-{i}@example.test','Giới hạn dòng','x',f'MANY_{i}','CNTT26'] for i in range(2001)])
(base/'oversize.csv').write_bytes(b'x'*(2*1024*1024+1))
rows=[['email','ho_ten','mat_khau','ma_giang_vien','khoa','hoc_ham_hoc_vi'],['import-gv@example.test','Giảng viên nhập','ImportFixture!234','GV_IMPORT','Công nghệ thông tin','TS.']]
xmlrows=[]
for n,row in enumerate(rows,1):
 cells=''.join(f'<c r="{chr(65+i)}{n}" t="inlineStr"><is><t>{escape(v)}</t></is></c>' for i,v in enumerate(row));xmlrows.append(f'<row r="{n}">{cells}</row>')
with ZipFile(base/'lecturers.xlsx','w',ZIP_DEFLATED) as z:
 z.writestr('[Content_Types].xml','<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="xml" ContentType="application/xml"/></Types>')
 z.writestr('xl/worksheets/sheet1.xml','<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>'+''.join(xmlrows)+'</sheetData></worksheet>')
with ZipFile(base/'xxe.xlsx','w',ZIP_DEFLATED) as z:z.writestr('xl/worksheets/sheet1.xml','<!DOCTYPE x [<!ENTITY xxe SYSTEM "file:///etc/passwd">]><worksheet><sheetData/></worksheet>')
print('Synthetic CSV/XLSX fixtures ready')
