import os
from fontTools.ttLib import TTFont
from fontTools.varLib.instancer import instantiateVariableFont,OverlapMode
from fontTools.pens.svgPathPen import SVGPathPen
from fontTools.pens.transformPen import TransformPen
from fontTools.pens.boundsPen import BoundsPen
H=os.path.dirname(os.path.abspath(__file__))
P,M,L,K,W='#0E3F35','#FF9F1C','#2FA36B','#0A1F1B','#FFFFFF'
MIST='#DDEBE1'
_c={}
def font(n,w):
  if (n,w) not in _c:
    f=TTFont(f'{H}/fonts/{n}.ttf')
    if 'fvar' in f: f=instantiateVariableFont(f,{**{a.axisTag:a.defaultValue for a in f['fvar'].axes},**({'opsz':60} if any(a.axisTag=='opsz' for a in f['fvar'].axes) else {}),'wght':w},overlap=OverlapMode.REMOVE)
    _c[n,w]=(f,f.getGlyphSet(),f.getBestCmap())
  return _c[n,w]
def kern(f):
  import functools
  return {}
def text(s,x,y,size,n='Gabarito',w=700,track=0):
  """left ink edge at x, baseline y -> (path d, right ink edge)"""
  import uharfbuzz as hb
  if not s: return '',x
  f,gs,cm=font(n,w); u=f['head'].unitsPerEm; k=size/u
  key=('hb',n,w)
  if key not in _c:
    import io; b=io.BytesIO(); f.save(b); _c[key]=hb.Font(hb.Face(b.getvalue()))
  buf=hb.Buffer(); buf.add_str(s); buf.guess_segment_properties(); hb.shape(_c[key],buf,{'kern':True,'liga':False})
  order=f.getGlyphOrder(); cx=0; out=[]; first=None; right=0
  for gi,gp in zip(buf.glyph_infos,buf.glyph_positions):
    g=order[gi.codepoint]; b=BoundsPen(gs); gs[g].draw(b)
    if b.bounds:
      if first is None: first=b.bounds[0]+cx
      pen=SVGPathPen(gs,ntos=lambda v:f'{v:.2f}'.rstrip('0').rstrip('.'))
      gs[g].draw(TransformPen(pen,(k,0,0,-k,x+(cx-first)*k,y))); out.append(pen.getCommands()); right=x+(cx+b.bounds[2]-first)*k
    cx+=gp.x_advance+track*u
  return ''.join(out),right
