from lib import *; import math,sys
def C(s,cx,y,z,n,c,w=700,tr=0,x=''):
  r=text(s,0,0,z,n,w,tr)[1]; return f'<path fill="{c}" {x} d="{text(s,cx-r/2,y,z,n,w,tr)[0]}"/>'
def Lf(s,x,y,z,n,c,w=700,tr=0): return f'<path fill="{c}" d="{text(s,x,y,z,n,w,tr)[0]}"/>'
def lg(i,stops,x1=0,y1=1,x2=1,y2=0): return f'<linearGradient id="{i}" x1="{x1}" y1="{y1}" x2="{x2}" y2="{y2}">'+''.join(f'<stop offset="{o}" stop-color="{c}"/>' for o,c in stops)+'</linearGradient>'
N='Agent of Transformation'; TG='Your future in focus'; T=[]
def tile(bg): 
  def f(g): T.append((g.__name__[1:].replace('_',' '),bg,g())); return g
  return f
@tile('#FFFFFF')
def _Glossy_app():
  return '<defs>'+lg('a1',[(0,'#FFB01F'),(.38,'#FF3D77'),(.72,'#A12BFF'),(1,'#4A35FF')])+'<radialGradient id="a2" cx=".3" cy=".05" r=".9"><stop offset="0" stop-color="#fff" stop-opacity=".38"/><stop offset=".6" stop-color="#fff" stop-opacity="0"/></radialGradient><filter id="s1" x="-40%" y="-40%" width="180%" height="190%"><feGaussianBlur stdDeviation="16"/></filter></defs><rect x="305" y="125" width="190" height="190" rx="50" fill="#C22BC0" opacity=".38" filter="url(#s1)"/><rect x="290" y="90" width="220" height="220" rx="58" fill="url(#a1)"/><rect x="290" y="90" width="220" height="220" rx="58" fill="url(#a2)"/><path d="M340 258L400 140L460 258" fill="none" stroke="#fff" stroke-width="27" stroke-linecap="round" stroke-linejoin="round"/><circle cx="400" cy="246" r="17" fill="#fff"/>'+C(N,400,412,50,'Outfit','#1C1330',700)+C(TG,400,462,28,'Outfit','#8A2BC9',500)
@tile('#FF4F18')
def _Bold_wing():
  bl=lambda x,y,k:f'<path transform="translate({x} {y}) scale({k})" fill="#fff" d="M0 0C125 6 240 -60 310 -146C286 -38 190 62 0 0z"/>'
  return bl(248,226,1)+bl(300,284,.8)+bl(350,332,.6)+f'<g transform="translate(76 0) skewX(-10)">'+C('AGENT OF',400,418,50,'Archivo','#fff',900,.01)+C('TRANSFORMATION',400,474,62,'Archivo','#fff',900,.0)+'</g>'
@tile('#F6F9FC')
def _Modern_tech():
  p=lambda x,h,g:f'<path fill="{g}" style="mix-blend-mode:multiply" d="M{x} 290L{x+h*.42} {290-h}h66L{x+66} 290z"/>'
  return '<defs>'+lg('c1',[(0,'#00C6FF'),(1,'#1F6BFF')])+lg('c2',[(0,'#5B5BFF'),(1,'#8B3DFF')])+lg('c3',[(0,'#FF5FA2'),(1,'#FF9A5A')])+'</defs>'+p(284,92,'url(#c1)')+p(332,146,'url(#c2)')+p(380,200,'url(#c3)')+C('agent of',400,378,56,'Sora','#0A2540',600,-.02)+C('transformation',400,440,56,'Sora','#0A2540',600,-.02)
@tile('#FFFFFF')
def _Hidden_arrow():
  z=78; o='';x=0; f,gs,cm=font('Montserrat',900); k=z/f['head'].unitsPerEm; H=.70*z; Y=325
  for ch in 'TRANSFORMATION':
    if ch=='A':
      w=64; m=x+w/2-1; o+=f'<path fill="#00B156" d="M{m} {Y-H-13}L{m+31} {Y-H+25}H{m+13.5}V{Y}H{m-13.5}V{Y-H+25}H{m-31}z"/>'; x+=w-1; continue
    g=gs[cm[ord(ch)]]; p=SVGPathPen(gs); g.draw(TransformPen(p,(k,0,0,-k,x,Y))); o+=f'<path fill="#101820" d="{p.getCommands()}"/>'; x+=g.width*k-1.5
  s=min(1,690/x); return f'<g transform="translate({400-x*s/2} {325*(1-s)}) scale({s})">{o}</g>'+C('AGENT OF',400,242,36,'Montserrat','#101820',800,.32)+C(TG,400,386,30,'Montserrat','#008A43',600)
@tile('#0E0E0E')
def _Luxury_initials():
  g='#D8B878'; return C('A',252,268,190,'Italiana',g,400)+C('O',400,268,190,'Italiana',g,400)+C('T',540,268,190,'Italiana',g,400)+f'<path stroke="{g}" stroke-width="1.6" d="M320 112V288M480 112V288" opacity=".75"/>'+C('AGENT OF TRANSFORMATION',400,376,32,'Italiana',"#F4EAD6",400,.2)+f'<path stroke="{g}" stroke-width="1.6" d="M372 412H428"/>'+C(TG,400,456,24,'Jost',g,400,.1)
@tile('#FFFFFF')
def _Butterfly():
  o='';
  def pet(L,w,r,c): return f'<path transform="rotate({r})" fill="{c}" style="mix-blend-mode:multiply" d="M0 0C{L*.18} {-w} {L*.7} {-w*1.25} {L*.93} {-w*.62}C{L*1.08} {-w*.2} {L*1.0} {w*.36} {L*.76} {w*.44}C{L*.5} {w*.52} {L*.2} {w*.3} 0 0z"/>'
  h=pet(168,62,-54,'url(#b1)')+pet(158,58,-22,'url(#b2)')+pet(118,48,14,'url(#b3)')+pet(98,38,46,'url(#b4)')
  return '<defs>'+lg('b1',[(0,'#FF3D8B'),(1,'#FF9D5C')],0,0,1,0)+lg('b2',[(0,'#8A2BE2'),(1,'#F25CC5')],0,0,1,0)+lg('b3',[(0,'#3B3BFF'),(1,'#7C8CFF')],0,0,1,0)+lg('b4',[(0,'#0097D8'),(1,'#45E0D0')],0,0,1,0)+f'</defs><g transform="translate(405 232)">{h}</g><g transform="translate(395 232) scale(-1 1)">{h}</g>'+C(N,400,414,48,'Jakarta','#2A1550',700,-.01)+C(TG,400,462,27,'Jakarta','#8A2BE2',500)
@tile('#3A0D2E')
def _Handwritten():
  return '<g transform="rotate(-5 400 280)">'+C('Agent of',300,222,92,'Yellowtail','#FFD9B0',400)+C('Transformation',400,340,138,'Yellowtail','#FFFFFF',400)+'<path fill="#FF7A59" d="M150 408C300 382 500 378 664 390C520 390 330 400 176 424C160 426 138 412 150 408z"/></g>'+C(TG,400,492,30,'Jost','#FFD9B0',400,.04)
@tile('#F4EBDD')
def _Geometric():
  return '<rect x="190" y="110" width="140" height="140" fill="#E4362B"/><path fill="#F4EBDD" d="M260 128L314 232H206z"/><rect x="330" y="110" width="140" height="140" fill="#F6B71C"/><circle cx="400" cy="180" r="53" fill="#17181C"/><rect x="470" y="110" width="140" height="140" fill="#1F4FBF"/><path fill="#F4EBDD" d="M487 128H593V164H558V232H522V164H487z"/>'+Lf('Agent of',190,326,60,'Space','#17181C',700,-.02)+Lf('Transformation',190,390,60,'Space','#17181C',700,-.02)+Lf(TG,191,444,29,'Space','#1F4FBF',500)
@tile('#C9F24E')
def _Lowercase_initials():
  k='#13230B'; r=lambda cx:f'<circle cx="{cx}" cy="206" r="56" fill="none" stroke="{k}" stroke-width="38"/>'
  return r(272)+f'<path fill="{k}" d="M309 131h38v150h-38z"/>'+r(432)+f'<path fill="none" stroke="{k}" stroke-width="38" d="M548 84V222Q548 262 588 262H606M512 150H606"/>'+C('agent of transformation',400,382,47,'Quicksand',k,700)+C('your future in focus',400,430,27,'Quicksand','#2F5216',700)
@tile('#FFFFFF')
def _Guiding_light():
  return '<defs><clipPath id="k"><circle cx="400" cy="190" r="122"/></clipPath></defs><g clip-path="url(#k)"><rect x="270" y="60" width="260" height="260" fill="#103A66"/><path fill="#FFD23F" d="M400 124L540 62V186zM400 124L260 62V186z"/><path fill="#fff" d="M379 156H421L437 300H363z"/><path fill="#F2583E" d="M375.400 188H424.600L428.100 220H371.900zM368.300 252H431.700L435.200 284H364.800z"/><path fill="#0B2745" d="M370 146H430V158H370zM382 106H418V146H382zM378 106Q400 78 422 106z"/><rect x="390" y="112" width="20" height="28" fill="#FFF4C2"/><path fill="#2F8FD0" d="M270 286Q302 270 335 286T400 286T465 286T530 286V330H270z"/></g>'+C('Agent of',400,382,50,'Poppins','#103A66',700)+C('Transformation',400,434,50,'Poppins','#103A66',700)+C(TG,400,478,27,'Outfit','#D2412A',500)
@tile('#0C1E3C')
def _Folded_bird():
  P=[('#1BA7A0','455 78 400 238 474 214'),('#FF8A5B','232 262 402 236 372 296'),('#FF6A3D','402 236 474 214 440 268 372 296'),('#FFB08C','440 268 462 217 520 142 540 162'),('#FFD166','520 142 586 172 540 162'),('#7FE7DC','332 74 326 249 402 236'),('#38C9BE','332 74 402 236 442 224')]
  return '<g transform="translate(-2 4)">'+''.join(f'<polygon points="{p}" fill="{c}" stroke="{c}" stroke-width=".8"/>' for c,p in P)+'</g>'+C(N,400,404,50,'Outfit','#fff',600)+C(TG,400,454,28,'Outfit','#7FE7DC',400)
@tile('#FBE9C6')
def _Retro_sunrise():
  o='<path fill="#E8622C" d="M318 256a82 82 0 0 1 164 0z"/>'
  for k in range(9): a=180+22.5*k; o+=f'<path transform="translate(400 256) rotate({a})" fill="{["#F5B335","#C8402B"][k%2]}" d="M98 -8H{152 if k%2 else 138}V8H98z"/>'
  o+=''.join(f'<rect x="{400-w/2}" y="{y}" width="{w}" height="10" rx="5" fill="{c}"/>' for y,w,c in((274,304,'#1F5D5B'),(294,200,'#1F5D5B')))
  return o+C('Agent of',400,372,58,'Shrikhand','#7A2417',400)+C('Transformation',400,436,66,'Shrikhand','#7A2417',400)+C(TG,400,484,28,'Outfit','#1F5D5B',500)
LUM=lambda h:sum(int(h[i:i+2],16)*w for i,w in((1,.3),(3,.59),(5,.11)))
def board(ts,start,cols,out):
  s='';W0,H0=800,560;rows=-(-len(ts)//cols)
  for i,(nm,bg,b) in enumerate(ts):
    x,y=i%cols*W0,i//cols*H0; c='#fff' if LUM(bg)<130 else '#111'; b2=re.sub(r'(id="|url\(#)',lambda m:m[1]+f't{start+i}',b)
    s+=f'<svg x="{x}" y="{y}" width="{W0}" height="{H0}" viewBox="0 0 800 560"><rect width="800" height="560" fill="{bg}"/>{b2}'+Lf(str(start+i),32,64,44,'Albert',c,800)+Lf(nm,34,96,20,'Albert',c,500)+'</svg>'
  for i in range(1,cols): s+=f'<rect x="{i*W0-1}" width="2" height="{rows*H0}" fill="#D5D5D5"/>'
  for i in range(1,rows): s+=f'<rect y="{i*H0-1}" height="2" width="{cols*W0}" fill="#D5D5D5"/>'
  open(out+'.html','w').write(f'<style>body{{margin:0}}</style><svg xmlns="http://www.w3.org/2000/svg" width="{cols*W0}" height="{rows*H0}" viewBox="0 0 {cols*W0} {rows*H0}">{s}</svg>'); return cols*W0,rows*H0
import re,json
if __name__=='__main__':
  json.dump([['b1',*board(T[:6],1,2,'b1')],['b2',*board(T[6:],7,2,'b2')]],open('b.json','w'))
