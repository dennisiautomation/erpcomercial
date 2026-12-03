# uso: python3 scripts/tracar-marca-stilovinte.py [alisamento=5.5] [angulo_de_canto=58]  → regrava resources/loja-modelos/stilovinte/marca.svg (só numpy + Pillow)
# Redesenha o monograma SV em VETOR a partir da imagem do logo (1083 px, JPEG): contorno em subpixel (marching squares),
# alisado ao longo da curva com os cantos preservados, e escrito como curvas de Bézier. Dourado = cores reais da imagem, linha a linha.
import numpy as np, math, json, sys
from PIL import Image, ImageFilter
import os; SRC=os.path.join(os.path.dirname(os.path.abspath(__file__)),'..','resources','loja-modelos','stilovinte','origem-logo.jpg')
X0,Y0,X1,Y1 = 418,362,678,522            # caixa do SV na imagem, com folga
UP=4; SIGMA=float(sys.argv[1]) if len(sys.argv)>1 else 5.5; CANTO=float(sys.argv[2]) if len(sys.argv)>2 else 58.0
im=Image.open(SRC).convert('RGB'); a=np.asarray(im).astype(float)
bg=np.array([235.,155.,184.]); d=np.sqrt(((a-bg)**2).sum(2))
alpha=np.clip(d/86.0,0,1)[Y0:Y1,X0:X1]
A=Image.fromarray((alpha*255).astype('uint8')).resize(((X1-X0)*UP,(Y1-Y0)*UP),Image.BICUBIC).filter(ImageFilter.GaussianBlur(UP*0.6))
F=np.asarray(A).astype(float)/255; H,W=F.shape; L=0.5
# ---- marching squares
ins=F>L
cel=(ins[:-1,:-1].astype(int)|(ins[:-1,1:].astype(int)<<1)|(ins[1:,1:].astype(int)<<2)|(ins[1:,:-1].astype(int)<<3))
ys,xs=np.where((cel>0)&(cel<15))
def cruz(p,q,vp,vq):
    t=(L-vp)/(vq-vp); return (p[0]+t*(q[0]-p[0]), p[1]+t*(q[1]-p[1]))
segs={}  # aresta -> lista de (ponto, outra aresta)
TAB={1:[('L','T')],2:[('T','R')],3:[('L','R')],4:[('R','B')],5:[('L','T'),('R','B')],6:[('T','B')],7:[('L','B')],8:[('B','L')],9:[('B','T')],10:[('T','R'),('B','L')],11:[('B','R')],12:[('R','L')],13:[('R','T')],14:[('T','L')]}
def aresta(y,x,lado):
    if lado=='T': return ('h',y,x)
    if lado=='B': return ('h',y+1,x)
    if lado=='L': return ('v',y,x)
    return ('v',y,x+1)
def ponto(e):
    k,y,x=e
    if k=='h': return cruz((x,y),(x+1,y),F[y,x],F[y,x+1])
    return cruz((x,y),(x,y+1),F[y,x],F[y+1,x])
viz={}
for y,x in zip(ys.tolist(),xs.tolist()):
    for l1,l2 in TAB[int(cel[y,x])]:
        e1,e2=aresta(y,x,l1),aresta(y,x,l2); viz.setdefault(e1,[]).append(e2); viz.setdefault(e2,[]).append(e1)
lacos=[]; vistos=set()
for e in list(viz):
    if e in vistos: continue
    laco=[e]; vistos.add(e); ant=None; cur=e
    while True:
        prox=[n for n in viz[cur] if n!=ant]
        prox=[n for n in prox if n not in vistos] or []
        if not prox: break
        ant,cur=cur,prox[0]; vistos.add(cur); laco.append(cur)
    pts=np.array([ponto(k) for k in laco])/UP
    per=np.sqrt((np.diff(np.vstack([pts,pts[:1]]),axis=0)**2).sum(1)).sum()
    if per>14: lacos.append(pts)
print('laços:',len(lacos),[round(float(np.sqrt((np.diff(np.vstack([p,p[:1]]),axis=0)**2).sum(1)).sum())) for p in lacos])
# ---- reamostra por comprimento, acha cantos, alisa trecho a trecho
PASSO=0.25
def reamostra(p,passo,fechado=True):
    q=np.vstack([p,p[:1]]) if fechado else p
    s=np.concatenate([[0],np.cumsum(np.sqrt((np.diff(q,axis=0)**2).sum(1)))]); n=max(4,int(round(s[-1]/passo)))
    t=np.linspace(0,s[-1],n,endpoint=not fechado)
    return np.stack([np.interp(t,s,q[:,0]),np.interp(t,s,q[:,1])],1)
def gauss(seg,sig):
    n=len(seg); r=int(sig*4); k=np.exp(-0.5*(np.arange(-r,r+1)/sig)**2); k/=k.sum()
    r2=min(r,n-1)
    ini=2*seg[0]-seg[1:r2+1][::-1]; fim=2*seg[-1]-seg[-r2-1:-1][::-1]
    pad=np.vstack([ini,seg,fim]); 
    if r2<r: pad=np.vstack([np.repeat(pad[:1],r-r2,0),pad,np.repeat(pad[-1:],r-r2,0)])
    out=np.stack([np.convolve(pad[:,0],k,'valid'),np.convolve(pad[:,1],k,'valid')],1)
    out[0]=seg[0]; out[-1]=seg[-1]; return out
def bezier(seg):  # Catmull-Rom → cúbicas
    n=len(seg); cmd=[]
    for i in range(n-1):
        p0=seg[i-1] if i>0 else 2*seg[0]-seg[1]; p1=seg[i]; p2=seg[i+1]; p3=seg[i+2] if i+2<n else 2*seg[-1]-seg[-2]
        c1=p1+(p2-p0)/6; c2=p2-(p3-p1)/6
        cmd.append('C%.2f %.2f %.2f %.2f %.2f %.2f'%(c1[0],c1[1],c2[0],c2[1],p2[0],p2[1]))
    return cmd
caminhos=[]; ncantos=[]
for p in lacos:
    q=reamostra(p,PASSO); n=len(q); k=int(3.0/PASSO)
    pre=gauss(np.vstack([q,q[:1]]),1.0/PASSO)[:-1]   # leve, só para medir o ângulo sem ruído
    v1=pre-np.roll(pre,k,0); v2=np.roll(pre,-k,0)-pre
    ang=np.degrees(np.arccos(np.clip((v1*v2).sum(1)/(np.linalg.norm(v1,axis=1)*np.linalg.norm(v2,axis=1)+1e-9),-1,1)))
    cantos=[i for i in range(n) if ang[i]>CANTO and ang[i]==max(ang[(i+j)%n] for j in range(-k,k+1))]
    ncantos.append(len(cantos))
    sig=SIGMA/PASSO
    if not cantos:
        tri=np.vstack([q,q,q]); s=gauss(tri,sig)[n:2*n]; pts=reamostra(s,1.6); pts=np.vstack([pts,pts[:1]])
        caminhos.append('M%.2f %.2f'%tuple(pts[0])+''.join(bezier(pts))+'Z'); continue
    partes=['M%.2f %.2f'%tuple(q[cantos[0]])]
    for a_,b_ in zip(cantos,cantos[1:]+[cantos[0]+n]):
        seg=np.array([q[i%n] for i in range(a_,b_+1)])
        s=gauss(seg,min(sig,max(1.0,len(seg)/6))) if len(seg)>8 else seg
        pts=reamostra(s,1.6,fechado=False) if len(seg)>8 else np.array([seg[0],seg[-1]])
        partes+=bezier(pts)
    caminhos.append(''.join(partes)+'Z')
print('cantos por laço:',ncantos)
# ---- dourado real da imagem: cor média do ouro por linha → gradiente vertical
ouro=np.asarray(im).astype(float)[Y0:Y1,X0:X1]; cheio=alpha>0.93; paradas=[]
linhas=[y for y in range(alpha.shape[0]) if cheio[y].sum()>6]
y0,y1=linhas[0],linhas[-1]
for i in range(0,11):
    yc=y0+(y1-y0)*i/10; jan=9; faixa=[y for y in linhas if abs(y-yc)<=jan]
    while not faixa: jan+=3; faixa=[y for y in linhas if abs(y-yc)<=jan]
    c=np.concatenate([ouro[y][cheio[y]] for y in faixa]).mean(0); paradas.append((i*10,'#%02x%02x%02x'%tuple(int(round(v)) for v in c)))
print(paradas)
w,h=X1-X0,Y1-Y0
xs_=np.concatenate([p[:,0] for p in lacos]); ys_=np.concatenate([p[:,1] for p in lacos]); m=3
vb=(xs_.min()-m, ys_.min()-m, xs_.max()-xs_.min()+2*m, ys_.max()-ys_.min()+2*m)
grad=''.join('<stop offset="%d%%" stop-color="%s"/>'%s for s in paradas)
svg='<svg xmlns="http://www.w3.org/2000/svg" viewBox="%.2f %.2f %.2f %.2f"><defs><linearGradient id="ouro" gradientUnits="userSpaceOnUse" x1="0" y1="%.1f" x2="0" y2="%.1f">%s</linearGradient></defs><path fill="url(#ouro)" d="%s"/></svg>'%(vb+(ys_.min(),ys_.max(),grad,' '.join(caminhos)))
open(os.path.join(os.path.dirname(SRC),'marca.svg'),'w').write(svg); print('marca.svg',len(svg),'bytes; viewBox',[round(v,1) for v in vb])
