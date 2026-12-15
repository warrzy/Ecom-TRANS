import json,sys,re
p=sys.argv[1]; l=json.load(open(p))
for pk in l['packages']+l['packages-dev']:
    repo=re.sub(r'^https://github.com/|\.git$','',pk['source']['url'])
    pk['dist']={'type':'zip','url':f"https://api.github.com/repos/{repo}/zipball/{pk['source']['reference']}",'reference':pk['source']['reference'],'shasum':''}
json.dump(l,open(p,'w'),indent=4); open(p,'a').write('\n')
