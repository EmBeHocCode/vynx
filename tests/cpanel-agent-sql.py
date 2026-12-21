"""Run only the actual query builders, in a new bootstrap-only synthetic MariaDB."""
import json
import os
import pathlib
import re
import subprocess
import sys
import tempfile

services = pathlib.Path(sys.argv[1]) / 'backend/services'

def extract(name, start, end):
    source = (services / name).read_text(encoding='utf-8')
    block = source[source.index('function '+start+'('):source.index('function '+end+'(')]
    assert block.count('function ') == 1 and not re.search(r'\b(require|include|eval)\b', block)
    return block

probe = '<?php\n' + extract('meow_ai.php','vynx_customer_stamp_sql','vynx_report_signup_query')
probe += extract('cpanel-agent.php','vynx_agent_customer_query','vynx_agent_order_total')
source = (services / 'cpanel-agent.php').read_text(encoding='utf-8')
start = source.index('function vynx_agent_order_total(')
total_sql = source[start:].split('$sql="',1)[1].split('";',1)[0]
assert total_sql.startswith('SET STATEMENT max_statement_time=2 FOR SELECT') and total_sql.count('?') == 2
assert ';' not in total_sql and '$' not in total_sql
probe += """
$r=['start'=>'2025-11-01 00:00:00','end'=>'2025-12-01 00:00:00'];
foreach (['registered','paid','not_paid'] as $metric) {
    foreach ($metric==='registered'?['all']:['all','vps','hosting'] as $product) {
        $queries[]=vynx_agent_customer_query(['customers',$metric,'2025-11',$product,'list'],$r);
    }
}
echo json_encode($queries,JSON_THROW_ON_ERROR);
"""
queries = json.loads(subprocess.check_output([os.environ.get('PHP_BIN','C:/xampp/php/php.exe'),'-n'],input=probe.encode()))
expected = [[1,2],[1], [1], [], [2], [2], [1,2]]
assert len(queries) == len(expected)
with tempfile.TemporaryDirectory(prefix='meow-agent-synthetic-') as path:
    root = pathlib.Path(path).resolve()
    sql = """CREATE DATABASE agent_synthetic;
USE agent_synthetic;
CREATE TABLE users(id INT PRIMARY KEY,username TEXT,level TEXT,create_date TEXT) ENGINE=InnoDB;
CREATE TABLE commerce_orders(id INT PRIMARY KEY,user_id INT,payment_status VARCHAR(20)) ENGINE=InnoDB;
CREATE TABLE commerce_order_items(order_id INT,product_kind VARCHAR(20)) ENGINE=InnoDB;
INSERT INTO users VALUES (1,'a1',NULL,'2025/11/01 00:00:00'),(2,'a2','user','2025-11-30 23:59:59'),(3,'a3','user','2025/12/01 00:00:00'),(4,'a4','user','2025/10/31 23:59:59'),(5,'a5','admin','2025/11/02 00:00:00'),(6,'a6','SP_ADMIN','2025-11-03 00:00:00'),(7,'a7',' staff ','2025-11-04 00:00:00'),(8,'a8','ai_bot','2025-11-05 00:00:00'),(9,'a9',NULL,NULL),(10,'a10','member','not a date'),(11,'a11','member','2025-11-31 00:00:00');
INSERT INTO commerce_orders VALUES (1,1,'paid'),(2,1,'paid'),(3,2,'partial'),(4,2,'unpaid'),(5,3,'paid'),(6,7,'paid');
INSERT INTO commerce_order_items VALUES (1,'vps'),(1,'vps'),(2,'vps'),(3,'hosting'),(4,'vps'),(5,'hosting'),(6,'hosting');
START TRANSACTION READ ONLY;
"""
    outputs = []
    for i, (count, listing, args) in enumerate(queries):
        for j, stmt in enumerate((count,listing)):
            assert stmt.count('?') == len(args) and ';' not in stmt
            assert stmt.startswith('SET STATEMENT max_statement_time=2 FOR SELECT ')
            for val in args:
                assert re.fullmatch(r'[0-9 :\-]+|vps|hosting',val)
                stmt = stmt.replace('?', "'"+val+"'",1)
            outfile = root / f'check{i}-{j}.tsv'
            outputs.append(outfile)
            sql += ' '.join(stmt.splitlines())+" INTO OUTFILE '"+outfile.as_posix()+"';\n"
    sql += """COMMIT;
ALTER TABLE commerce_orders ADD created_at DATETIME, ADD fulfillment_status VARCHAR(30) DEFAULT 'completed', ADD currency CHAR(3) DEFAULT 'VND';
ALTER TABLE commerce_order_items ADD quantity INT DEFAULT 1, ADD unit_price INT DEFAULT 200, ADD line_total INT DEFAULT 200;
UPDATE commerce_orders SET created_at='2025-11-01 00:00:00';
UPDATE commerce_orders SET created_at='2025-12-01 00:00:00' WHERE id=5;
UPDATE commerce_orders SET fulfillment_status='review' WHERE id=1;
INSERT INTO commerce_order_items(order_id,product_kind) VALUES (1,'hosting');
START TRANSACTION READ ONLY;
"""
    # Order 1 has three lines and both products. Exclude the first instant of December.
    for name,start,end in [('mixed','2025-11-01','2025-12-01'),('empty','2025-10-01','2025-11-01')]:
        stmt=total_sql.replace('?',"'"+start+"'",1).replace('?',"'"+end+"'",1)
        outfile=root/(name+'.tsv')
        outputs.append(outfile)
        sql += ' '.join(stmt.splitlines())+" INTO OUTFILE '"+outfile.as_posix()+"';\n"
    sql += 'COMMIT;\n'
    proc = subprocess.run([os.environ.get('MARIADB_BIN','C:/xampp/mysql/bin/mysqld.exe'),'--no-defaults','--bootstrap','--skip-networking','--datadir='+path,'--tmpdir='+path,'--secure-file-priv='+path,'--innodb-buffer-pool-size=32M','--innodb-log-file-size=8M'],cwd=path,input=sql.encode(),capture_output=True,timeout=30)
    if proc.returncode or not all(f.is_file() for f in outputs):
        raise SystemExit(proc.stderr.decode(errors='replace')[-1000:])
    for i, ids in enumerate(expected):
        assert outputs[2*i].read_text().strip() == str(len(ids)), i
        assert outputs[2*i+1].read_text().splitlines() == [f'{n}\ta{n}' for n in ids], i
    assert outputs[-2].read_text().split()==['5','3','1','0']
    assert outputs[-1].read_text().split()==['0','0','0','0']
    if sys.argv[2:] == ['--receipt']:
        import hashlib
        count, listing, args = queries[0]
        def sha(sql):
            return hashlib.sha256(sql.replace('\r\n','\n').encode()).hexdigest()
        rows = [dict(id=int(key),username=login) for key,login in
                (line.split('\t') for line in outputs[1].read_text().splitlines())]
        print(json.dumps({'countSql':sha(count),'listSql':sha(listing),'args':args,
                          'total':int(outputs[0].read_text()),'rows':rows}))
    else:
        print('PASS: 16 MariaDB queries; network disabled; 11 synthetic accounts, 6 orders, mixed and empty periods')
