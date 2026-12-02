import fitz, json, sys
vals=json.load(open(sys.argv[2],encoding='utf8'))
p=fitz.open(sys.argv[1])[0]
chars=[]
for b in p.get_text('rawdict')['blocks']:
    for l in b.get('lines',[]):
        for s in l['spans']:
            for c in s['chars']: chars.append((c['c'],c['origin'],c['bbox'],s['font'],s['size'],s['color']))
txt=''.join(c[0] for c in chars)
out={}
for k,v in vals.items():
    i=txt.find(v)
    if i<0: print('NO',k); continue
    cs=chars[i:i+len(v)]
    out[k]=dict(x=round(cs[0][1][0],2),y=round(cs[0][1][1],2),x2=round(cs[-1][2][2],2),font=cs[0][3],size=cs[0][4],color=hex(cs[0][5]))
    print(k,out[k])
json.dump(out,open(sys.argv[3],'w'),indent=1)
