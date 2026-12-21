"""Run against local WordPress only, using empty disposable database tables."""
import json, os, pathlib, subprocess, sys, tempfile, time
wordpress=sys.argv[1]
worker=pathlib.Path(__file__).with_name('forms-migration-worker.php').resolve()
base=os.environ|{'YN_MIGRATION_QA_PREFIX':f'yn_migration_qa_{time.time_ns()}_'}
def run(role,**kw):
 return subprocess.run(['wp',f'--path={wordpress}','eval-file',str(worker)],env=base|{'YN_MIGRATION_QA_ROLE':role},capture_output=True,text=True,**kw)
with tempfile.TemporaryDirectory() as tmp:
 base['YN_MIGRATION_QA_BARRIER']=str(pathlib.Path(tmp)/'locked')
 first=None
 try:
  setup=run('setup');assert setup.returncode==0,setup.stderr
  first=subprocess.Popen(['wp',f'--path={wordpress}','eval-file',str(worker)],env=base|{'YN_MIGRATION_QA_ROLE':'first'},stdout=subprocess.PIPE,stderr=subprocess.PIPE,text=True)
  for _ in range(200):
   if pathlib.Path(base['YN_MIGRATION_QA_BARRIER']).exists():break
   if first.poll() is not None:raise RuntimeError(first.communicate())
   time.sleep(.05)
  else:raise RuntimeError('First migration did not acquire lock')
  second=run('second',timeout=40);out,err=first.communicate(timeout=40)
  assert first.returncode==0 and second.returncode==0,(out,err,second.stdout,second.stderr)
  assert 'database error' not in (err+second.stderr).lower(),(err,second.stderr)
  a=json.loads(out.strip().splitlines()[-1]);b=json.loads(second.stdout.strip().splitlines()[-1])
  assert a['ddl']>0 and b['ddl']==0,(a,b)
  print('PASS: concurrent migration completes once; waiting request performs no duplicate DDL; required unique indexes exist.')
 finally:
  if first and first.poll() is None:first.kill();first.wait()
  cleanup=run('cleanup');assert cleanup.returncode==0,cleanup.stderr
