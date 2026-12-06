<?php
require_role(['admin']);
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="class-list-template.csv"');
echo "\xEF\xBB\xBF";                                   // BOM so Excel shows accents correctly
echo "StudentNo,Lastname,Firstname,Middlename,Address,Course,Section,Birthday\r\n";
echo "2026-0001,Peña,María Teresa,Muñoz,\"Brgy. Caluluan, Concepcion\",BSCS,BSCS 1-A,2007-03-14\r\n";
echo "2026-0002,Dela Cruz,Juan,Santos,Sta. Rita,BSCS,BSCS 1-A,2006-11-02\r\n";
