import fitz, sys, warnings
from PIL import Image, ImageChops
def img(p,n=0,dpi=100):
    pix=fitz.open(p)[n].get_pixmap(dpi=dpi); return Image.frombytes('RGB',(pix.width,pix.height),pix.samples)
a=img(sys.argv[1]); b=img(sys.argv[2])
d=ImageChops.difference(a,b).convert('L'); n=sum(1 for v in d.getdata() if v>40)
print('diff bbox',d.getbbox(),'pixels>40:',n, 'de', a.width*a.height)
if len(sys.argv)>3: d.point(lambda v:255 if v>40 else 0).save(sys.argv[3])
