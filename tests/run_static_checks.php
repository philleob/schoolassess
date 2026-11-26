<?php
declare(strict_types=1);
$root=dirname(__DIR__);$files=[];$it=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root,FilesystemIterator::SKIP_DOTS));foreach($it as $f){if($f->isFile()&&$f->getExtension()==='php')$files[]=$f->getPathname();}
$fail=[];foreach($files as $file){$cmd=escapeshellarg(PHP_BINARY).' -l '.escapeshellarg($file).' 2>&1';exec($cmd,$out,$code);if($code!==0)$fail[]=$file.': '.implode("\n",$out);$out=[];}
if($fail){fwrite(STDERR,implode("\n",$fail)."\n");exit(1);}echo 'PASS: '.count($files).' PHP files passed syntax checks.'.PHP_EOL;
$ruleTest=escapeshellarg(PHP_BINARY).' '.escapeshellarg($root.'/tests/assessment_rules_test.php').' 2>&1';exec($ruleTest,$ruleOut,$ruleCode);if($ruleCode!==0){fwrite(STDERR,implode("\n",$ruleOut)."\n");exit(1);}echo implode("\n",$ruleOut)."\n";$schema=file_get_contents($root.'/database/schema.sql');foreach(['schools','users','learners','classes','streams','subjects','academic_years','terms','assessments','assessment_marks','attendance','report_snapshots','audit_logs','invoices'] as $table){if(!str_contains($schema,'CREATE TABLE IF NOT EXISTS '.$table.' ')){fwrite(STDERR,'Missing schema table: '.$table.PHP_EOL);exit(1);}}
if(!str_contains($schema,'score DECIMAL(7,2) NULL')){fwrite(STDERR,'Missing nullable mark score field.'.PHP_EOL);exit(1);}echo 'PASS: core schema table and nullable-score checks.'.PHP_EOL;
