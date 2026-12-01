/* GLSL — 장면 공통 헤더 · 블룸 · 최종 합성 */
(function () {
  const MG = (window.MG = window.MG || {});
  const S = (MG.glsl = {});

  /* 모든 장면 셰이더 앞에 붙는 공통부.
     dp = 캔버스 픽셀 좌표(y 아래로 증가) → JS 레이아웃 좌표와 그대로 맞음 */
  S.header = `#version 300 es
precision highp float;
precision highp int;
in vec2 vUv;
out vec4 fragColor;
uniform vec2 uRes;
uniform float uT;
uniform float uLT;
uniform float uU;
uniform sampler2D uText;
#define PI 3.14159265359
#define TAU 6.28318530718
float sat(float x){ return clamp(x,0.,1.); }
vec3 sat3(vec3 x){ return clamp(x,0.,1.); }
float hash12(vec2 p){ vec3 p3=fract(vec3(p.xyx)*.1031); p3+=dot(p3,p3.yzx+33.33); return fract((p3.x+p3.y)*p3.z); }
vec2 hash22(vec2 p){ vec3 p3=fract(vec3(p.xyx)*vec3(.1031,.1030,.0973)); p3+=dot(p3,p3.yzx+33.33); return fract((p3.xx+p3.yz)*p3.zy); }
float vnoise(vec2 p){ vec2 i=floor(p), f=fract(p); vec2 u=f*f*(3.-2.*f);
  return mix(mix(hash12(i),hash12(i+vec2(1,0)),u.x), mix(hash12(i+vec2(0,1)),hash12(i+vec2(1,1)),u.x), u.y); }
float fbm(vec2 p){ float a=.5, s=0.; mat2 m=mat2(1.6,1.2,-1.2,1.6); for(int i=0;i<6;i++){ s+=a*vnoise(p); p=m*p; a*=.5; } return s; }
float fbm3(vec2 p){ float a=.5, s=0.; mat2 m=mat2(1.6,1.2,-1.2,1.6); for(int i=0;i<3;i++){ s+=a*vnoise(p); p=m*p; a*=.5; } return s; }
mat2 rot(float a){ float c=cos(a), s=sin(a); return mat2(c,-s,s,c); }
vec3 hex(float r,float g,float b){ return pow(vec3(r,g,b)/255., vec3(2.2)); }
float bayer2(vec2 a){ a=floor(a); return fract(dot(a, vec2(.5, a.y*.75))); }
float bayer4(vec2 a){ return bayer2(.5*a)*.25 + bayer2(a); }
float bayer8(vec2 a){ return bayer4(.5*a)*.25 + bayer2(a); }
vec2 pix(){ return vec2(gl_FragCoord.x, uRes.y - gl_FragCoord.y); }
vec4 txAt(vec2 dp){ return texture(uText, vec2(dp.x/uRes.x, 1. - dp.y/uRes.y)); }
// 무지개 박막 간섭색 (CD·유리 큐브 레퍼런스)
vec3 spectrum(float x){ return 0.5 + 0.5*cos(TAU*(x + vec3(0.0, 0.33, 0.67))); }
// 네 갈래 별 (무드보드의 4-point star). p: 중심 기준, s: 크기
vec3 sparkle(vec2 p, float s, float rays){
  vec2 a = abs(p)/s;
  float ast = pow(pow(a.x+1e-4, 2./3.) + pow(a.y+1e-4, 2./3.), 1.5);
  float body = exp(-ast*ast*6.);
  float core = exp(-length(p)/(s*.05));
  float rx = exp(-abs(p.y)/(s*.012)) * exp(-abs(p.x)/(s*1.6*rays));
  float ry = exp(-abs(p.x)/(s*.012)) * exp(-abs(p.y)/(s*1.1*rays));
  float halo = exp(-length(p)/(s*.9));
  return vec3(1.,.98,.95)*(body*1.6 + core*5. + (rx+ry)*1.2) + vec3(.25,.45,1.)*halo*.35;
}
`;

  /* ---------- 블룸 ---------- */
  S.prefilter = `#version 300 es
precision highp float;
in vec2 vUv; out vec4 fragColor;
uniform sampler2D uSrc; uniform vec2 uTexel; uniform float uThresh, uKnee;
vec3 tap(vec2 uv){ return texture(uSrc, uv).rgb; }
float luma(vec3 c){ return dot(c, vec3(.2126,.7152,.0722)); }
vec3 karis(vec3 c){ return c/(1.+luma(c)*.5); }
void main(){
  vec2 t = uTexel;
  vec3 a=tap(vUv+t*vec2(-2,2)), b=tap(vUv+t*vec2(0,2)), c=tap(vUv+t*vec2(2,2));
  vec3 d=tap(vUv+t*vec2(-2,0)), e=tap(vUv), f=tap(vUv+t*vec2(2,0));
  vec3 g=tap(vUv+t*vec2(-2,-2)), h=tap(vUv+t*vec2(0,-2)), i=tap(vUv+t*vec2(2,-2));
  vec3 j=tap(vUv+t*vec2(-1,1)), k=tap(vUv+t*vec2(1,1)), l=tap(vUv+t*vec2(-1,-1)), m=tap(vUv+t*vec2(1,-1));
  vec3 col = karis((j+k+l+m)*.25)*.5 + karis((a+b+d+e)*.25)*.125 + karis((b+c+e+f)*.25)*.125 + karis((d+e+g+h)*.25)*.125 + karis((e+f+h+i)*.25)*.125;
  float br = max(col.r, max(col.g, col.b));
  float soft = clamp(br - uThresh + uKnee, 0., 2.*uKnee);
  soft = soft*soft/(4.*uKnee + 1e-4);
  float w = max(soft, br - uThresh)/max(br, 1e-4);
  fragColor = vec4(col*w, 1.);
}`;
  S.down = `#version 300 es
precision highp float;
in vec2 vUv; out vec4 fragColor;
uniform sampler2D uSrc; uniform vec2 uTexel;
vec3 tap(vec2 uv){ return texture(uSrc, uv).rgb; }
void main(){
  vec2 t = uTexel;
  vec3 a=tap(vUv+t*vec2(-2,2)), b=tap(vUv+t*vec2(0,2)), c=tap(vUv+t*vec2(2,2));
  vec3 d=tap(vUv+t*vec2(-2,0)), e=tap(vUv), f=tap(vUv+t*vec2(2,0));
  vec3 g=tap(vUv+t*vec2(-2,-2)), h=tap(vUv+t*vec2(0,-2)), i=tap(vUv+t*vec2(2,-2));
  vec3 j=tap(vUv+t*vec2(-1,1)), k=tap(vUv+t*vec2(1,1)), l=tap(vUv+t*vec2(-1,-1)), m=tap(vUv+t*vec2(1,-1));
  vec3 col = e*.125 + (a+c+g+i)*.03125 + (b+d+f+h)*.0625 + (j+k+l+m)*.125;
  fragColor = vec4(col, 1.);
}`;
  S.up = `#version 300 es
precision highp float;
in vec2 vUv; out vec4 fragColor;
uniform sampler2D uSrc; uniform vec2 uTexel; uniform float uRadius;
vec3 tap(vec2 uv){ return texture(uSrc, uv).rgb; }
void main(){
  vec2 t = uTexel*uRadius;
  vec3 col = tap(vUv)*4.;
  col += (tap(vUv+vec2(-t.x,0.)) + tap(vUv+vec2(t.x,0.)) + tap(vUv+vec2(0.,-t.y)) + tap(vUv+vec2(0.,t.y)))*2.;
  col += tap(vUv+vec2(-t.x,-t.y)) + tap(vUv+vec2(t.x,-t.y)) + tap(vUv+vec2(-t.x,t.y)) + tap(vUv+vec2(t.x,t.y));
  fragColor = vec4(col/16., 1.);
}`;

  /* ---------- 최종 합성 ----------
     충격 흔들림 → 컷 글리치(띠 밀림·픽셀 소트·RGB 분리) → 색수차(5탭 분광) → 블룸·할레이션
     → 노출 → 숄더 톤매핑 → 감마 → 디더 디졸브 → 비네트·CRT → 그레인·먼지 */
  S.composite = `#version 300 es
precision highp float;
in vec2 vUv; out vec4 fragColor;
uniform sampler2D uScene, uBloom;
uniform vec2 uRes;
uniform float uTime, uU;
uniform float uBloomK, uCA, uGrain, uVig, uExpo, uCRT, uDis, uDisCell, uLift, uSat;
uniform float uGlitch, uHal, uDust;
uniform vec2 uShake;
uniform vec3 uLiftCol;
float hash12(vec2 p){ vec3 p3=fract(vec3(p.xyx)*.1031); p3+=dot(p3,p3.yzx+33.33); return fract((p3.x+p3.y)*p3.z); }
float bayer2(vec2 a){ a=floor(a); return fract(dot(a, vec2(.5, a.y*.75))); }
float bayer4(vec2 a){ return bayer2(.5*a)*.25 + bayer2(a); }
float bayer8(vec2 a){ return bayer4(.5*a)*.25 + bayer2(a); }
vec3 shoulder(vec3 x){ const float k=.74; vec3 o=max(x-k,0.); return min(x,vec3(k)) + (1.-k)*(1.-exp(-o/(1.-k))); }
vec3 sceneCA(vec2 uv){
  vec2 d = uv - .5;
  d.x *= uRes.x/uRes.y;
  float r = length(d);
  vec2 off = (uv-.5) * uCA * (.0007 + r*r*.0026);
  vec3 acc = vec3(0.);
  for(int i=0;i<5;i++){
    float f = float(i)/4.;
    vec3 w = clamp(vec3(1.-abs(f)*2., 1.-abs(f-.5)*2., 1.-abs(f-1.)*2.), 0., 1.);
    acc += texture(uScene, uv - off*(f-.5)*2.).rgb * w;
  }
  return acc / vec3(1.5, 2., 1.5);
}
void main(){
  vec2 uv = vUv;
  float tick = floor(uTime*24.);
  // 충격 흔들림 (장면의 hits 에 적힌 순간에만)
  uv += uShake;
  if(uCRT > 0.){
    vec2 c = uv*2.-1.;
    c *= 1. + uCRT*.045*dot(c.yx,c.yx);
    uv = c*.5+.5;
  }
  // 컷 글리치: 가로 띠 밀림 + 세로로 늘어나는 픽셀 소트 블록 + 채널 분리
  float split = 0.;
  float swapB = 0.;
  if(uGlitch > 0.){
    float gt = floor(uTime*30.);
    float bands = mix(8., 46., hash12(vec2(gt, 1.)));
    float by = floor(uv.y*bands);
    float h = hash12(vec2(by, gt));
    float act = step(1. - uGlitch*.7, h);
    uv.x += (hash12(vec2(by, gt + 7.)) - .5) * .22 * uGlitch * act;
    float cols = mix(12., 60., hash12(vec2(gt, 5.)));
    float bx = floor(uv.x*cols);
    float sortB = step(1. - uGlitch*.28, hash12(vec2(bx*1.7 + by, gt + 3.)));
    float top = by/bands;
    uv.y = mix(uv.y, top + .002, sortB);
    swapB = step(1. - uGlitch*.12, hash12(vec2(bx + 11., by + gt)));
    split = uGlitch * (.004 + .012*hash12(vec2(by, gt + 1.)));
  }
  vec3 col = sceneCA(uv);
  if(split > 0.){
    col.r = texture(uScene, uv + vec2(split, 0.)).r;
    col.b = texture(uScene, uv - vec2(split, 0.)).b;
  }
  vec3 bl = texture(uBloom, uv).rgb;
  col += bl * uBloomK;
  // 할레이션: 밝은 곳 둘레의 붉은 번짐 (필름 질감)
  col += vec3(1., .3, .12) * dot(bl, vec3(.3,.5,.2)) * uHal;
  col *= uExpo;
  col = shoulder(max(col, 0.));
  float l = dot(col, vec3(.2126,.7152,.0722));
  col = mix(vec3(l), col, uSat);
  col = pow(col, vec3(1./2.2));
  col += uLiftCol * uLift * (1.-col);
  // 글리치 조각: 채널을 돌리면 파랑 장면에서 초록 조각이 생겨, 색은 두고 밝기만 띄운 조각으로
  col = mix(col, vec3(dot(col, vec3(.3,.5,.2)))*.6 + .32, swapB*.8);

  // 1비트 디더 디졸브 (무드보드의 도트 석상)
  if(uDis > 0.){
    vec2 cell = floor(gl_FragCoord.xy/uDisCell);
    vec2 cuv = (cell+.5)*uDisCell/uRes;
    vec3 cs = texture(uScene, cuv).rgb + texture(uBloom, cuv).rgb*uBloomK;
    float lum = pow(dot(shoulder(max(cs*uExpo,0.)), vec3(.2126,.7152,.0722)), 1./2.2);
    lum = max(lum - .07, 0.)/.93; // 바닥 검정은 점으로 찍지 않음
    float b = bayer8(cell);
    float on = step(b + .02, lum*1.15*(1.-clamp((uDis-.35)/.65,0.,1.)));
    vec3 tint = mix(vec3(1.), normalize(col+1e-3)*1.6, .25);
    col = mix(col, vec3(on)*tint, smoothstep(0., .35, uDis));
  }

  vec2 q = vUv - .5;
  q.x *= uRes.x/uRes.y;
  col *= mix(1., smoothstep(1.25, .25, length(q)), uVig);

  if(uCRT > 0.){
    float sl = .5 + .5*sin(gl_FragCoord.y*PI_HALF());
    col *= 1. - uCRT*.18*sl;
    vec2 e = abs(uv-.5)*2.;
    col *= smoothstep(1., .985, max(e.x, e.y));
  }

  // 그레인 (휘도 + 약한 색 입자) · 먼지
  vec2 g = gl_FragCoord.xy;
  float n = (hash12(g + tick*vec2(17.31, 41.7)) + hash12(g*1.37 + tick*vec2(5.1, 9.3)) - 1.);
  vec3 cn = vec3(hash12(g*.91 + tick*3.3), hash12(g*1.13 + tick*7.7), hash12(g*.77 + tick*1.9)) - .5;
  float lw = 1. - pow(abs(dot(col, vec3(.333))-.45)*1.8, 2.)*.6;
  col += (n + cn*.45) * uGrain * lw;
  vec2 dc = floor(g/(2.5*max(uU,.4)));
  float dh = hash12(dc + tick*13.17);
  if(dh > .99988) col = mix(col, vec3(step(.99994, dh)), .5*uDust);
  fragColor = vec4(col, 1.);
}`.replace('PI_HALF()', '(3.14159265/(2.*max(uU,.5)))');
})();
