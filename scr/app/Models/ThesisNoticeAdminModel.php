<?php
namespace App\Models;
final class ThesisNoticeAdminModel extends \BaseModel
{
    private function scope(array $q): array {$w='loai=?';$p=[$q['type']];if($q['search']!==''){$w.=' AND (LOCATE(?,tieu_de)>0 OR LOCATE(?,noi_dung)>0)';array_push($p,$q['search'],$q['search']);}if($q['state']!==''){$w.=' AND trang_thai=?';$p[]=$q['state'];}return [$w,$p];}
    public function total(array $q): int {[$w,$p]=$this->scope($q);return (int)$this->queryOne('SELECT COUNT(*) n FROM thong_bao_do_an_timeline WHERE '.$w,$p)['n'];}
    public function page(array $q,int $offset): array {[$w,$p]=$this->scope($q);return $this->query('SELECT * FROM thong_bao_do_an_timeline WHERE '.$w.' ORDER BY thu_tu,id LIMIT 10 OFFSET '.max(0,$offset),$p);}
    public function nextOrder(string $type): int {return min(10000,1+(int)$this->queryOne('SELECT COALESCE(MAX(thu_tu),0) n FROM thong_bao_do_an_timeline WHERE loai=?',[$type])['n']);}
    public function counts(): array {$out=['co_so_nganh'=>0,'chuyen_nganh'=>0];foreach($this->query('SELECT loai,COUNT(*) n FROM thong_bao_do_an_timeline GROUP BY loai') as $r)if(isset($out[$r['loai']]))$out[$r['loai']]=(int)$r['n'];return $out;}
    public function latest(string $kind,bool $lock=false): ?array {$table=['page'=>'thong_bao_do_an_content','notice'=>'thong_bao_do_an_notice'][$kind];return $this->queryOne('SELECT * FROM '.$table.' ORDER BY id DESC LIMIT 1'.($lock?' FOR UPDATE':''))?:null;}
    public function timeline(int $id,bool $lock=false): ?array {return $this->queryOne('SELECT * FROM thong_bao_do_an_timeline WHERE id=?'.($lock?' FOR UPDATE':''),[$id])?:null;}
    public function lock(): void {(new LeaderAccountsModel())->lockLeaders();}
}
