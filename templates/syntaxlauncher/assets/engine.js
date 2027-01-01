import { resources, cloudMap } from './materials.js?v=6'
// Otoczenie jest liczone raz na trasę. Jednostką siatki jest krawędź bloku.
const B=120,N=160,layer=N*N,levels=40
let origin=80
const blocks=new Uint8Array(layer*levels),light=new Uint8Array(blocks.length*4)
const tiles=new Uint8Array(148*256*4)
const cell=(x,y,z)=>x+origin+(z+64)*N+(y+24)*layer
const put=(x,y,z,v)=>{if(x>=-origin&&x<N-origin&&z>=-64&&z<96&&y>=-24&&y<16)blocks[cell(x,y,z)]=v}
let seed=83
function rand(){seed=seed*16807%2147483647;return seed/2147483647}
// Atlas z dostarczonej paczki Classique, łącznie z paskami animacji.
for(const [id,pixels] of Object.entries(resources)){
 const decoded=atob(pixels)
 tiles.set(Uint8Array.from(decoded,c=>c.charCodeAt(0)),+id*1024)
}
const lights=[]
const warm=[1.54,.75,.22],blue=[.09,.75,1.3],purple=[.66,.25,1.4]
function lamp(x,y,z,r,c=warm){lights.push([x,y,z,r,c])}
function get(x,y,z){return blocks[cell(x,y,z)]}
function column(x,z,a,b,id){for(let y=a;y<=b;y++)put(x,y,z,id)}
function tree(x,y,z,pine){
 const h=Math.min(y+22,pine?8+(rand()*5|0):5+(rand()*3|0))
 if(h<4)return
 for(let j=0;j<(pine?h-2:4);j++){
  const r=pine?Math.min(3,Math.floor(j/3)+(j%2)):j===0?1:2
  for(let i=-r;i<=r;i++)for(let k=-r;k<=r;k++){
   if(i*i+k*k>r*r+1||rand()<.05)continue
   put(x+i,y-h+j,z+k,pine?16:j<2?38:7)
  }
 }
 column(x,z,y-h+2,y-1,pine?26:8)
}
function house(x,y,z){
 for(let u=-4;u<=4;u++)for(let k=-7;k<=0;k++){
  column(x+u,z+k,y,5,6)
  const log=(Math.abs(u)===4||Math.abs(u)===1)&&(k===0||k===-7)
  for(let j=1;j<=9-Math.abs(u);j++){
   let c=log?8:j===1||j===5?22:21
   if((j===2||j===3)&&(Math.abs(u)===3||Math.abs(u)===2||k===-5||k===-4))c=17
   if(u===0&&j===7)c=17
   if(k===0&&u===0&&j<4)c=j===1?52:j===2?51:22
   put(x+u,y-j,z+k,c)
  }
 }
 for(let u=-5;u<=5;u++)for(let k=-8;k<=1;k++){
  let h=y-10+Math.abs(u)
  put(x+u,h,z+k,k===1?22:24)
  if(u!==0)put(x+u,h+1,z+k,22)
 }
 column(x+3,z-4,y-11,y-7,6)
 for(let u of [-3,3]){
  put(x+u,y-1,z+1,3);put(x+u,y-2,z+1,41)
  lamp(x+u,y-3,z+1,5,[1,.44,.08])
 }
 for(let u=-1;u<=1;u++)put(x+u,y-4,z+1,22)
 put(x,y-3,z+1,44);lamp(x,y-3,z+1,4)
}
function valley(){
 for(let z=0;z<=95;z++)for(let x=-53;x<=53;x++){
  const bank=Math.abs(x-1.6*Math.sin((z-48)*.18))
  const slope=Math.max(0,bank-4)
  const ridge=Math.max(0,46-z+.9*Math.sin(x*.55)+2*Math.cos(x*.23))
  let h=bank<3.6?4:Math.round(1.7-slope*.27+Math.sin(z*.34+x*.27)*1.3+Math.sin(.21*x)*Math.cos(.26*z)*1.2)
  h-=Math.round(Math.min(9,ridge*.98)+Math.max(0,28-z)*.31+Math.sin(x*.34+z*.17)*Math.min(3,ridge*.2))
  if(z<42&&Math.abs(x)<11)h=Math.min(h,-6-Math.round(Math.min(6,(42-z)*.6)+1.4*Math.cos(x*.43+z*.3)))
  h=Math.max(-21,h)
  if(x>=6&&x<=18&&z>=55&&z<=65)h=-1
  if(x>=-14&&x<=-8&&z>=46&&z<=55)h=1
  column(x,z,h,7,1)
  if(h>2)column(x,z,3,h-1,9)
  const cliff=z<46&&z>27&&Math.abs(x)<18
  if(!cliff||rand()<.25){
   put(x,h,z,h<-16?35:h>=2?25:3)
   put(x,h+1,z,2);put(x,h+2,z,2)
  }
  if(Math.abs(x)>5&&h>-16&&h<2&&!(x>0&&x<=20&&z>52&&z<84)&&!(x<0&&x>=-14&&z>38&&z<56)){
   if(rand()<(z<46?.024:.036))tree(x,h,z,z<48||Math.abs(x)>15)
   else if(rand()<.43&&!get(x,h-1,z))put(x,h-1,z,rand()<.7?40:41+(rand()*3|0))
  }
 }
 // Potok i roślinność u stóp skalnej kaskady.
 for(let x=-15;x<=-7;x++)for(let z=40;z<=47;z++){
  const h=-10+Math.round(.37*Math.abs(x+10.5)-.5*(47-z))
  column(x,z,h+1,4,13);put(x,h,z,3)
  if(x>=-11&&x<=-10)put(x,h,z,9)
  else if(rand()<.4)put(x,h-1,z,40)
 }
 for(let x=-11;x<=-10;x++)column(x,48,-10,2,34)
 for(let z=49;z<=52;z++)for(let x=-12;x<=-4;x++)put(x,2,z,9)
 for(let x=-4;x<=4;x++)for(let z=42;z<=94;z++){
  column(x,z,-15,1,0)
  if(z<54){put(x,2,z,0);put(x,3,z,9)}
 }
 house(11,-1,62)
 for(let k=0;k<6;k++){
  const x=11-k,z=64+k
  column(x,z,-1,4,21);column(x-1,z,-1,4,21)
 }
 for(let x=-7;x<=7;x++){
  const y=Math.abs(x)>5?1:0
  for(let z=53;z<=55;z++)put(x,y,z,21)
  if(Math.abs(x)===5||Math.abs(x)===2){
   for(let z of [53,55])column(x,z,y-1,4,8)
   put(x,y-2,55,45)
  }
 }
 for(let x of [-13,-16])tree(x,-1,74+x%4,false)
 for(let z=57;z<=65;z++)for(let x=5;x<=18;x++){
  if(z<64&&x>=6&&x<17)continue
  if(get(x,-1,z)===3&&rand()<.66)put(x,-2,z,rand()<.5?40:41+(rand()*3|0))
 }
 for(let x=-11;x<=-5;x++)for(let z=56;z<=69;z++){
  const h=1+Math.round(.07*(x+6)+.52*Math.cos(z*.45))
  column(x,z,-10,h-1,0);column(x,z,h,4,2);put(x,h,z,3)
  if(rand()<.7)put(x,h-1,z,rand()<.54?40:41+(rand()*3|0))
 }
 tree(-10,1,59,false)
 for(let x=-6;x<=-4;x++)for(let z=68;z<=75;z++)if(get(x,2,z)===25&&rand()<.47)put(x,1,z,40)
 for(let z=0;z<96;z++)for(let x=-72;x<72;x++){
  if(cloudMap.charCodeAt(Math.floor(z/3)*48+Math.floor((x+72)/3))>127)put(x,-23,z,19)
 }
}
function tunnel(x,z,a,length,side,theme){
 const u=Math.sin(a*Math.PI/180),v=-Math.cos(a*Math.PI/180)
 const pos=(s,k)=>[Math.round(x+u*s-v*k),Math.round(z+v*s+u*k)]
 const axis=Math.abs(u*v)<.01
 for(let s=0;s<length;s+=.5){
  const [X,Z]=pos(s,0)
  const w=3.7+.42*Math.sin(s*.37)+.33*Math.sin(s*.78)
  for(let i=-4;i<=4;i++)for(let j=-4;j<=4;j++){
   let d=Math.hypot(i,j)
   if(d>w)continue
   let top=-4+Math.floor(2.6*(d/w)**3)
   column(X+i,Z+j,top,d>w-.8?1:2,0)
  }
 }
 if(side){const [lx,lz]=pos(11,0);lamp(lx,0,lz,8,blue);return}
 const set=(s,k,h,id)=>{let [X,Z]=pos(s,k);put(X,h,Z,id)}
 for(let s=5;s<=length-4;s++){
  if(axis){
   set(s,0,3,Math.abs(u)>.5?47:46)
   for(let k of [-1,1])set(s,k,3,rand()<.3?28:13)
  }
  if(s>6&&s<length-6&&s%9<3){
   const sign=s%18<9?1:-1
   const r=rand()
   set(s,3*sign,2,r<.65?13:28)
   if(r<.44)set(s,3*sign,1,1)
   if(r<.32)set(s,2*sign,2,13)
   set(s,-2*sign,-4,13)
  }
  if(s>10&&s<18){
   for(let k of [2,3,4]){
    set(s,k,2,0);set(s,k,3,theme==='start'||theme==='pomoc'?9:10)
   }
  }
  if(s>=18&&s<23)for(let k of [-3,-4]){set(s,k,2,0);set(s,k,3,10)}
 }
 const [ax,az]=pos(14,3),[bx,bz]=pos(20,-3)
 lamp(ax,2,az,7,theme==='start'||theme==='pomoc'?blue:[1.6,.38,.04])
 lamp(bx,2,bz,7,[1.9,.45,.06])
 for(let s of [8,19,29,39]){
  if(s>length-2)continue
  for(let k=-4;k<=4;k++){
   set(s,k,-3,22)
   if(Math.abs(k)===3){
    for(let j=-2;j<=2;j++)set(s,k,j,8)
    set(s,k,2,32)
   }
   if(Math.abs(k)===2)set(s,k,-2,21)
  }
  let dir=s===19?-1:1
  set(s,dir,-2,44)
  let [X,Z]=pos(s,dir);lamp(X,-2,Z,7)
  if(s===19||s===29){
   set(s+1,-2*dir,2,36);set(s+2,-2*dir,2,36)
   set(s+1,-2*dir,1,45)
  }
 }
 // Pnącza i nacieki pod stropem, poza pasem ruchu kamery.
 for(let s=5;s<length-4;s+=4){
  if([8,19,29,39].includes(s))continue
  const side=s%8===1?1:-1
  const [X,Z]=pos(s,side*2)
  let y=-4
  while(y<0&&get(X,y,Z))y++
  if(y>=-1||!get(X,y-1,Z))continue
  if(s%12===1){
   put(X,y,Z,55)
   if(!get(X,2,Z)&&get(X,3,Z)===1)put(X,2,Z,56)
  }else{
   if(y<-2)put(X,y++,Z,54)
   put(X,y,Z,s%8===1?53:57)
   if(s%8===1)lamp(X,y,Z,4,[.57,.34,.06])
  }
 }
 const [cx,cz]=pos(length-6,0)
 lamp(cx,-1,cz,7,theme==='funkcje'?purple:[.1,.42,.67])
}
function terrain(intro,theme){
 origin=intro?80:nodes[0].turn>0?36:124
 seed=intro?3911:800+(Math.random()*800|0)
 blocks.fill(0);light.fill(0);lights.length=0
 const ore=theme==='pobierz'?4:theme==='funkcje'?15:theme==='pomoc'?39:5
 for(let z=-62;z<=(intro?0:62);z++)for(let x=intro?-40:2-origin;x<=(intro?40:N-origin-3);x++)column(x,z,intro?-12:-7,7,1)
 if(intro)valley()
 // Rozproszone żyły w skale, z kilkoma odcieniami łupków i andezytu.
 for(let i=0;i<(intro?1200:10000);i++){
  let x=intro?(rand()*24|0)-12:(rand()*(N-6)|0)-origin+3
  let y=(rand()*11|0)-6,z=intro?(rand()*50|0)-8:(rand()*116|0)-58
  const p=rand(),type=p<.43?13:p<.65?29:p<.72?27:p<.8?28:p<.88?39:p<.94?4:ore
  for(let q=0;q<7;q++){
   if(get(x,y,z)===1)put(x,y,z,type)
   if(q%2)x+=rand()<.5?-1:1
   else if(rand()<.5)z+=rand()<.5?-1:1
   else y+=rand()<.5?-1:1
  }
 }
 if(intro){
  tunnel(0,0,180,43,false,'start')
  // Zarośnięty nawis i skalne półki po obu stronach wejścia.
  for(let i=-8;i<=8;i++){
   const h=-6-Math.round(Math.cos(i*.7)*1.3)
   const z=42+(Math.abs(i)>4?2:0)
   for(let j=40;j<=z;j++){
    column(i,j,h,-5,13)
    put(i,h-1,j,3)
    if(rand()<.6)put(i,h-2,j,40)
   }
   if(Math.abs(i)>3){
    column(i,z,h-1,3,1)
    put(i,h-2,z,3)
    if(rand()<.6){
     const down=h+Math.floor(rand()*3)
     column(i,z+1,h-2,down-1,7)
     put(i,down,z+1,54);put(i,down+1,z+1,53)
    }
   }
  }
  for(let i=-9;i<=-6;i++)for(let j=46;j<=48;j++){
   let h=-1+Math.round(.8*Math.sin(i+j))
   column(i,j,h,2,13)
   if(rand()<.55){put(i,h,j,3);put(i,h-1,j,rand()<.4?41:40)}
  }
  for(let z=39;z<=51;z++){
   for(let k=-3;k<=3;k++)column(k,z,-3+Math.floor(Math.abs(k)/2),2,0)
   for(let k=-1;k<=1;k++)put(k,3,z,k===0?46:21)
   if(z===42||z===46||z===51)for(const k of [-1,1])column(k,z,3,5,8)
   if(z===51)for(let k=-1;k<=1;k++)put(k,2,z,22)
   if(z>=47)for(let k of [-2,2]){put(k,3,z,21);if(z===51){column(k,z,1,5,8);put(k,0,z,45)}}
   if(z===42)for(let k=-5;k<=5;k++){
    put(k,-4,z,22)
    if(Math.abs(k)===4)column(k,z,-3,3,8)
    if(Math.abs(k)===3){put(k,-3,z,21);put(k,-2,z,44);lamp(k,-2,z,6)}
   }
  }
 }
 for(let i=0;i<nodes.length;i++){
  const n=nodes[i],x=n.x/B,z=n.z/B,last=i===nodes.length-1
  if(!last)tunnel(x,z,n.a+n.turn,D/B,false,theme)
  if(i===0||last){
   for(const a of [-90,90])if(last||a!==n.turn)tunnel(x,z,n.a+a,16,true,theme)
  }else tunnel(x,z,n.a-n.turn,18,true,theme)
  for(let u=-5;u<=5;u++)for(let v=-5;v<=5;v++)if(u*u+v*v<=27)column(Math.round(x)+u,Math.round(z)+v,-4,2,0)
  lamp(x,-2,z,8,[.34,.46,.74])
  if(i===0||last){
   const a=n.a*Math.PI/180
   for(let u=-5;u<=5;u++)for(let j=-4;j<=3;j++){
    const xx=Math.round(x+u*Math.cos(a)+5*Math.sin(a)),zz=Math.round(z+u*Math.sin(a)-5*Math.cos(a))
    const b=Math.abs(u)===5||j===-4||j===3?32:12
    put(xx,j,zz,b)
    if(Math.abs(u)===4&&j===-2){
     const x1=xx-Math.round(Math.sin(a)),z1=zz+Math.round(Math.cos(a))
     put(x1,j-1,z1,22);put(x1,j,z1,44);lamp(x1,j,z1,6)
    }
   }
  }
 }
 // Usuń odpryski pozostawione między wykutymi odnogami.
 for(let z=-60;z<=(intro?39:60);z++)for(let y=-4;y<3;y++)for(let x=intro?-7:1-origin;x<=(intro?7:N-origin-2);x++){
  let p=cell(x,y,z),id=blocks[p]
  if(!id||id>39||id===12||id===8||id===22||id===21||id===32)continue
  if(id===1&&y===2&&blocks[p+layer])blocks[p]=(x+z)%4===0?11:6
  if(id===1&&y===1&&blocks[p+layer]===1&&z%7===1)blocks[p]=14
  if(!blocks[p-layer]&&!blocks[p+layer]&&(!blocks[p-1]+!blocks[p+1]+!blocks[p-N]+!blocks[p+N])>=3)blocks[p]=0
 }
 illuminate(intro)
}
function illuminate(intro){
 const minX=intro?-54:1-origin,maxX=intro?54:N-origin-2
 for(let y=intro?-23:-6;y<=6;y++)for(let z=intro?-5:-63;z<=(intro?94:63);z++)for(let x=minX;x<=maxX;x++){
  const p=cell(x,y,z),id=blocks[p]
  if(id>0&&id<40)continue
  if(!id&&!(blocks[p-1]||blocks[p+1]||blocks[p-N]||blocks[p+N]||blocks[p-layer]||blocks[p+layer]))continue
  const sun=intro?Math.max(clamp((z-35)/10),clamp((-y-8)/5)):0
  let direct=sun
  if(sun)for(let ray=1;ray<=Math.min(y+23,22);ray++){
   let c=blocks[p-ray*layer+Math.round(.96*ray)+N*Math.round(.46*ray)]
   if(c>0&&c<40&&c!==19){direct*=c===7||c===38||c===16?.33:0;if(direct<.05)break}
  }
  let r=.29+.26*sun+.86*direct,g=.34+.36*sun+.60*direct,b=.48+.31*sun+.24*direct
  for(let k=0;k<lights.length;k++){
   let l=lights[k],w=1-((x-l[0])**2+(y-l[1])**2+(z-l[2])**2)/(l[3]*l[3])
   if(w>0){
    w=w*w*w
    r+=l[4][0]*w;g+=l[4][1]*w;b+=l[4][2]*w
   }
  }
  light[4*p]=Math.min(255,r*123);light[4*p+1]=Math.min(255,g*123);light[4*p+2]=Math.min(255,b*123)
 }
 for(let p=0;p<blocks.length;p++)light[4*p+3]=blocks[p]
}

const surface=document.querySelector('#sl-scene'),canvas=document.querySelector('#sl-cpu')
const rad=Math.PI/180
let gpu,buffer,ctx,quality,slow=0,lastDraw
function gpuRenderer(){
 const gl=surface.getContext('webgl2',{alpha:false,antialias:false})
 if(!gl)return
 const p=gl.createProgram()
 function add(type,src){
  const s=gl.createShader(type);gl.shaderSource(s,'#version 300 es\n'+src);gl.compileShader(s)
  if(!gl.getShaderParameter(s,gl.COMPILE_STATUS))throw Error(gl.getShaderInfoLog(s))
  gl.attachShader(p,s)
 }
 add(gl.VERTEX_SHADER,`
 out vec2 ray;
 void main(){
 vec2 a=vec2(gl_VertexID==1?3.:-1.,gl_VertexID==2?3.:-1.);
 ray=a*vec2(1.,-1.);gl_Position=vec4(a,0.,1.);
 }`)
 add(gl.FRAGMENT_SHADER,`
 precision highp float;
 precision highp int;
 uniform highp sampler3D grid;
 uniform highp sampler2DArray atlas;
 uniform vec3 eye;
 uniform mat3 basis;
 uniform float time;
 in vec2 ray;
 out vec4 result;
 void main(){
 vec3 d=basis*vec3(ray,1.);
 vec3 stepDir=mix(vec3(-1.),vec3(1.),greaterThan(d,vec3(0.)));
 vec3 delta=1./max(abs(d),vec3(.000001));
 vec3 dist=(.5+stepDir*(.5-fract(eye)))*delta;
 ivec3 cell=ivec3(floor(eye));
 vec3 sky=mix(vec3(.18,.55,.98),vec3(.99,.93,.73),smoothstep(.0,.69,.69+normalize(d).y));
 float sun=max(0.,dot(normalize(d),normalize(vec3(.38,-.31,-1.))));
 sky+=vec3(1.,.64,.18)*(pow(sun,36.)*.56+pow(sun,520.));
 result=vec4(sky,1.);
 for(int i=0;i<112;i++){
 int k=dist.x<dist.y?(dist.x<dist.z?0:2):(dist.y<dist.z?1:2);
 float t=dist[k];dist[k]+=delta[k];
 cell[k]+=int(stepDir[k]);
 if(any(lessThan(cell,ivec3(0)))||any(greaterThanEqual(cell,ivec3(160,40,160))))break;
 int id=int(texelFetch(grid,cell,0).a*255.+.5);
 if(id==0)continue;
 vec3 hit=eye+d*t;
 vec2 uv=k==0?hit.zy:(k==1?hit.xz:hit.xy);
 if((id==7||id==16||id==38)&&texelFetch(atlas,ivec3(ivec2(fract(uv)*16.),id),0).a<.5)continue;
 if(id==46||id==47){
  if(k!=1||d.y<0.||texelFetch(atlas,ivec3(ivec2(fract(uv)*16.),id),0).a<.5)id=21;
 }else if((id>=40&&id<=45)||(id>=53&&id<=57)){
  vec3 center=vec3(cell)+.5;
  vec3 front=normalize(vec3(basis[2].x,0.,basis[2].z));
  float h=dot(center-eye,front)/dot(d,front);
  if(h<t||h>min(dist.x,min(dist.y,dist.z)))continue;
  vec3 local=eye+d*h-center;
  uv=vec2(dot(local,vec3(-front.z,0.,front.x)),local.y)+.5;
  if(any(lessThan(uv,vec2(0.)))||any(greaterThanEqual(uv,vec2(1.))))continue;
  if(texelFetch(atlas,ivec3(ivec2(fract(uv)*16.),id),0).a<.5)continue;
 }
 if(k==1){
  if(id==3)id=d.y>0.?20:2;
  if(id==8)id=18;
  if(id==26)id=48;
  if(id==36)id=d.y>0.?49:50;
 }
 int tile=id;
 int frame=int(time*10.);
 if(id==9)tile=64+frame%32;
 if(id==10)tile=96+19-abs(frame%38-19);
 if(id==34)tile=116+int(time*20.)%32;
 if(id==34)uv.y-=time*.81;
 ivec2 px=ivec2(fract(uv)*16.);
 vec3 c=texelFetch(atlas,ivec3(px,tile),0).rgb;
 vec3 lp=hit;lp[k]-=.5*stepDir[k];
 vec3 l=textureLod(grid,lp/vec3(160.,40.,160.),0.).rgb*2.08;
 float shade=k==0?(d.x<0.?1.:.77):k==2?.90:d.y>0.?1.08:.66;
 if(id==10||id==17||id==19||id==44||id==45){l=vec3(id==19?1.12:1.28);shade=1.;}
 if(id==4||id==15||id==53)l=max(l,vec3(.8));
 if(id==9||id==34){
  float wave=sin(uv.x*4.+time*1.1)*.025+sin(uv.y*8.-time)*.025;
  c=mix(c,vec3(.53,.86,.97),.17+wave+pow(1.-abs(normalize(d).y),4.)*.52);
  l=max(l,vec3(.62));
 }
 float outdoor=smoothstep(100.,120.,hit.z);
 float fog=1.-exp(-t*mix(.023,.014,outdoor));
 vec3 air=mix(vec3(.055,.078,.145),vec3(.66,.83,.91),outdoor);
 vec3 lit=c*l*shade;
 result=vec4(mix(lit,air,fog*.78),1.);return;
 }
 }`)
 gl.linkProgram(p);if(!gl.getProgramParameter(p,gl.LINK_STATUS))throw Error(gl.getProgramInfoLog(p))
 gl.useProgram(p)
 const loc=k=>gl.getUniformLocation(p,k)
 const vol=gl.TEXTURE_3D
 function sampler(i,type,name){
  gl.activeTexture(gl.TEXTURE0+i);gl.bindTexture(type,gl.createTexture())
  gl.texParameteri(type,gl.TEXTURE_MIN_FILTER,gl.NEAREST);gl.texParameteri(type,gl.TEXTURE_MAG_FILTER,gl.NEAREST)
  gl.uniform1i(loc(name),i)
 }
 sampler(0,gl.TEXTURE_2D_ARRAY,'atlas');gl.texImage3D(gl.TEXTURE_2D_ARRAY,0,gl.RGBA8,16,16,tiles.length/1024,0,gl.RGBA,gl.UNSIGNED_BYTE,tiles)
 sampler(1,vol,'grid')
 gl.texParameteri(vol,gl.TEXTURE_MIN_FILTER,gl.LINEAR)
 gl.texParameteri(vol,gl.TEXTURE_MAG_FILTER,gl.LINEAR)
 for(let axis of [gl.TEXTURE_WRAP_S,gl.TEXTURE_WRAP_T,gl.TEXTURE_WRAP_R])gl.texParameteri(vol,axis,gl.CLAMP_TO_EDGE)
 gl.texStorage3D(vol,1,gl.RGBA8,N,levels,N)
 const eye=loc('eye'),basis=loc('basis'),time=loc('time')
 return {upload(){
  const data=new Uint32Array(blocks.length),src=new Uint32Array(light.buffer)
  for(let z=0;z<N;z++)for(let y=0;y<levels;y++){
   let start=z*N+y*layer
   data.set(src.subarray(start,start+N),(z*levels+y)*N)
  }
  gl.texSubImage3D(vol,0,0,0,0,N,levels,N,gl.RGBA,gl.UNSIGNED_BYTE,new Uint8Array(data.buffer))
 },draw(o,m,t){
  gl.viewport(0,0,surface.width,surface.height)
  gl.uniform3fv(eye,o);gl.uniformMatrix3fv(basis,false,m);gl.uniform1f(time,t)
  gl.drawArrays(gl.TRIANGLES,0,3)
 }}
}
try{gpu=gpuRenderer()}catch(e){console.warn(e)}
surface.addEventListener('webglcontextlost',()=>{gpu=null;document.dispatchEvent(new Event('sl:cancel'))})
function resolution(){
 const c=gpu?surface:canvas
 const scale=Math.min(devicePixelRatio,quality/Math.sqrt(innerWidth*innerHeight))
 c.width=Math.max(1,Math.round(innerWidth*scale));c.height=Math.max(1,Math.round(innerHeight*scale))
 if(!gpu){ctx=canvas.getContext('2d',{alpha:false});buffer=ctx.createImageData(c.width,c.height)}
}
function upload(){
 motes.width=Math.min(1450,innerWidth);motes.height=motes.width*innerHeight/innerWidth
 quality=gpu?2050:540;slow=0;lastDraw=0;resolution()
 gpu?.upload();surface.hidden=!gpu;canvas.hidden=!!gpu
}
// Programowe śledzenie promieni w tej samej siatce dla urządzeń bez WebGL 2.
function cpu(o,m,t){
 const w=canvas.width,h=canvas.height,data=buffer.data
 t%=1000
 const [x,y,z]=o,ix=x|0,iy=y|0,iz=z|0
 let j=0
 const mag=Math.hypot(m[6],m[8]),fx=m[6]/mag,fz=m[8]/mag
 for(let row=0;row<h;row++){
  let b=2*(row+.5)/h-1
  for(let col=0;col<w;col++,j+=4){
   let a=2*(col+.5)/w-1,dx=m[0]*a+m[3]*b+m[6],dy=m[1]*a+m[4]*b+m[7],dz=m[2]*a+m[5]*b+m[8]
   let ux=dx>0?1:-1,uy=dy>0?1:-1,uz=dz>0?1:-1
   let rx=1/(Math.abs(dx)+1e-8),ry=1/(Math.abs(dy)+1e-8),rz=1/(Math.abs(dz)+1e-8)
   let tx=(.5+ux*(.5-x+ix))*rx,ty=(.5+uy*(.5-y+iy))*ry,tz=(.5+uz*(.5-z+iz))*rz
   let X=ix,Y=iy,Z=iz,p=X+Y*layer+Z*N,k,d,id=0,prev,U,V
   for(let i=0;i<100;i++){
    prev=p
    if(tx<ty&&tx<tz){k=0;d=tx;tx+=rx;X+=ux;p+=ux;if(X<0||X>=N)break}
    else if(ty<tz){k=1;d=ty;ty+=ry;Y+=uy;p+=uy*layer;if(Y<0||Y>=levels)break}
    else{k=2;d=tz;tz+=rz;Z+=uz;p+=uz*N;if(Z<0||Z>=N)break}
    id=blocks[p]
    if(id===7||id===16||id===38){
     const u=k===0?z+dz*d:x+dx*d,v=k===1?z+dz*d:y+dy*d
     if(!tiles[(id*256+(v*16&15)*16+(u*16&15))*4+3]){id=0;continue}
    }
    if(id===46||id===47){
     if(k!==1||dy<0||!tiles[(id*256+((z+dz*d)*16&15)*16+((x+dx*d)*16&15))*4+3])id=21
    }else if((id>=40&&id<=45)||(id>=53&&id<=57)){
     let depth=((X+.5-x)*fx+(Z+.5-z)*fz)/(dx*fx+dz*fz)
     if(depth<d||depth>Math.min(tx,ty,tz)){id=0;continue}
     U=.5-(x+dx*depth-X-.5)*fz+(z+dz*depth-Z-.5)*fx
     V=y+dy*depth-Y
     if(U<0||U>=1||V<0||V>=1){id=0;continue}
     if(!tiles[(id*256+(V*16&15)*16+(U*16&15))*4+3]){id=0;continue}
    }
    if(id)break
   }
   data[j+3]=255
   if(!id){
    const q=ease(clamp(1+dy/Math.sqrt(dx*dx+dy*dy+dz*dz)/.69))
    data[j]=46+206*q;data[j+1]=140+97*q;data[j+2]=250-64*q;continue
   }
   let u=k===0?z+dz*d:x+dx*d,v=k===1?z+dz*d:y+dy*d
   if(k===1){
    if(id===3)id=dy>0?20:2
    if(id===8)id=18
    if(id===26)id=48
    if(id===36)id=dy>0?49:50
   }
   let fu=u-(u|0)-.5,fv=v-(v|0)-.5
   let du=(k===0?N:1)*(fu<0?-1:1),dv=(k===1?N:layer)*(fv<0?-1:1)
   fu=Math.abs(fu);fv=Math.abs(fv)
   if((id>=40&&id<46)||(id>=53&&id<=57)){u=U;v=V}
   let tile=id
   if(id===9)tile=64+(t*10|0)%32
   if(id===10)tile=96+19-Math.abs((t*10|0)%38-19)
   if(id===34)tile=116+(t*20|0)%32
   if(id===34)v-=t*.81
   let idx=(tile*256+((v*16&15)*16)+(u*16&15))*4
   let shade=k===0?(dx<0?1:.77):k===2?.90:dy>0?1.08:.66
   const outdoor=clamp((z+dz*d-100)/20)
   let fog=clamp(d*(.023-.009*outdoor)),l=prev*4
   fog=.78*fog/(1+fog*.65)
   const emissive=id===10||id===17||id===19||id===44||id===45
   const water=id===9||id===34
   const refl=water?.17+.52*(1-Math.min(1,Math.abs(dy)))**4:0
   for(let q=0;q<3;q++){
    let illum=mix(mix(light[l+q],light[l+q+du*4],fu),mix(light[l+q+dv*4],light[l+q+(du+dv)*4],fu),fv)/123
    if(id===4||id===15||id===53)illum=Math.max(illum,.8)
    let color=tiles[idx+q]*illum*shade
    if(emissive)color=tiles[idx+q]*(id===19?1.12:1.28)
    if(water)color=mix(tiles[idx+q],q===0?135:q===1?219:247,refl)*Math.max(illum,.62)*shade
    data[j+q]=mix(color,mix(14+q*11,168+q*33,outdoor),fog)
   }
  }
 }
 ctx.putImageData(buffer,0,0)
}
function drawScene(x,y,z,a,bank,pitch){
 let now=performance.now()
 if(lastDraw&&now-lastDraw>34)slow++;else slow=Math.max(0,slow-1)
 if(slow>=5&&quality>(gpu?1100:350)){quality*=.87;resolution();slow=0}
 lastDraw=now
 const ca=Math.cos(rad*a),sa=Math.sin(rad*a),cb=Math.cos(rad*bank),sb=Math.sin(rad*bank),cp=Math.cos(rad*pitch),sp=Math.sin(rad*pitch)
 function basis(u,v,w){
  const h=u*cb+v*sb,j=v*cb-u*sb,k=w*cp-j*sp
  return [h*ca-k*sa,j*cp+w*sp,h*sa+k*ca]
 }
 const matrix=[...basis(innerWidth/2/f,0,0),...basis(0,innerHeight/2/f,0),...basis(0,0,-1)]
 const eye=[x/B+origin+.5,y/B+24.5,z/B+64.5]
 dust(eye,matrix,now*.001)
 if(gpu)gpu.draw(eye,matrix,now*.001);else cpu(eye,matrix,now*.001)
}
// Drobiny światła rozproszone w objętości korytarza.
const motes=document.querySelector('#sl-particles'),brush=motes.getContext('2d')
function dust(eye,m,t){
 const w=motes.width,h=motes.height
 brush.clearRect(0,0,w,h)
 const ox=Math.floor(eye[0]),oy=Math.floor(eye[1]),oz=Math.floor(eye[2])
 const sx=2*f/innerWidth,sy=2*f/innerHeight
 for(let x=ox-5;x<=ox+5;x++)for(let z=oz-5;z<=oz+5;z++)for(let y=oy-3;y<=oy+3;y++){
  let k=(x*73856093^y*19349663^z*83492791)>>>0
  if(k%5!==0||blocks[x+y*layer+z*N])continue
  let a=x-eye[0]+(k&255)/256,b=y-eye[1]+.5+.39*Math.sin(t*1.6+k),c=z-eye[2]+((k>>12)&255)/256
  let depth=m[6]*a+m[7]*b+m[8]*c
  if(depth<.5||depth>5)continue
  let u=(m[0]*a+m[1]*b+m[2]*c)*sx*sx/depth,v=(m[3]*a+m[4]*b+m[5]*c)*sy*sy/depth
  if(Math.abs(u)>1||Math.abs(v)>1)continue
  brush.globalAlpha=.68*Math.sin(Math.PI*(depth-.5)/4.5)**2
  brush.fillStyle=k%3?'#ffde84':'#9aefff'
  const size=Math.max(1,6/depth)
  brush.fillRect((u+1)*w/2,(v+1)*h/2,size,size)
 }
}

// Jednostki świata w pikselach CSS, oś lotu lokalnie w kierunku -Z.
const world=document.querySelector('#sl-world'),space=document.querySelector('#sl-space'),site=document.querySelector('#sl-shell'),boot=document.querySelector('#sl-boot')
const T=(x,y,z)=>'translate3d('+x+'px,'+y+'px,'+z+'px) ',Y=a=>'rotateY('+(-a)+'deg) ',X=a=>'rotateX('+a+'deg) ',Z=a=>'rotateZ('+a+'deg) '
const H=460,R=396,L=2800,D=2*H+L,panels=24
function add(parent,cls,tf){let e=document.createElement('div');e.className=cls;e.style.transform=tf;parent.append(e);return e}
let nodes=[],stage,scale,f,zoom,stop,arrive
function layout(){
 let w=innerWidth,h=innerHeight
 f=Math.min(w*.58,h*.74);scale=Math.min(740/w,678/h)
 zoom=f*scale-H+7;stop=405
 space.style.perspective=f+'px'
}
function construct(intro,target){
 layout();world.replaceChildren();nodes=[]
 let x=0,z=0,a=0
 for(let i=0;i<(intro?1:4);i++){
  const root=add(world,'sl-room',T(x,0,z)+Y(a)),last=intro||i===3
  const turn=(Math.random()<.5?-1:1)*(i===0||last?90:45)
  nodes.push({root,x,z,a,turn})
  if(i===0||last){
   const screen=add(root,'sl-room',T(0,0,7-H))
   if(i===0)stage=screen
   if(last)arrive=screen
  }
  a+=turn;x+=D*Math.sin(a*Math.PI/180);z-=D*Math.cos(a*Math.PI/180)
 }
 terrain(intro,target);upload();mount(stage)
}
function mount(parent){
 if(parent.moveBefore&&site.isConnected)parent.moveBefore(site,null);else parent.append(site)
 Object.assign(site.style,{width:innerWidth+'px',height:innerHeight+'px',transform:'translate(-50%,-50%) scale('+scale+')'})
}
function camera(x,z,a,bank=0,y=0,pitch=0){
 world.style.transform=T(0,0,f)+Z(bank)+X(pitch)+Y(-a)+T(-x,-y,-z)
 drawScene(x,y,z,a,bank,pitch)
}
function approach(node,d){camera(node.x-d*Math.sin(node.a*Math.PI/180),node.z+d*Math.cos(node.a*Math.PI/180),node.a)}
const clamp=x=>Math.max(0,Math.min(1,x)),ease=x=>x*x*(3-2*x),mix=(a,b,t)=>a+(b-a)*t
function fly(t,intro){
 if(intro){
 if(t<5200){
 const s=t/5200,d=mix(80*B,stop,mix(1-(1-s)**1.37,ease(s),.52))
 const dive=clamp((d/B-43)/34)
 site.style.visibility=d<31*B?'visible':'hidden'
 const pan=ease(dive)
 camera(-1.35*B*pan,d,7*pan,1.45*Math.sin(s*Math.PI*2)*(1-s),-10*B*pan,-17*Math.sin(Math.PI*dive)-10*pan)
 }
 else if(t<6900){
 site.style.visibility="visible";approach(nodes[0],stop)
 let p=clamp((t-5200)/1500)
 boot.style.opacity=clamp((1-p)*6)
 boot.querySelector('progress').value=p
 boot.querySelector('span').textContent=['Inicjalizacja systemu','Ładowanie modułów','Uruchamianie interfejsu','System gotowy'][Math.min(3,Math.floor(p*4))]
 }else{site.style.visibility="visible";boot.hidden=true;approach(nodes[0],mix(stop,zoom,ease(clamp((t-6900)/1250))))}
 }else travel(t)
}

// Prędkości stycznych podajemy w jednostkach świata na milisekundę.
// Sąsiednie krzywe współdzielą pozycję i wektor prędkości.
function hermite(a,b,va,vb,ms,s){
 return mix(a,b,ease(s))+ms*s*(1-s)*((1-s)*va-s*vb)
}
// Jeden parametr drogi dla prostych i obu łuków. Prędkość nie zależy od skrętu.
function trajectory(t){
 const launch=1390,landing=5300,start=650,end=1120
 const tangent=1000,theta=Math.PI/4,radius=tangent/Math.tan(theta/2)
 const arc=radius*theta,loss=2*tangent-arc
 const speed=(3*D-start-end-2*loss)/(landing-launch)
 if(t<launch){
  const turn=nodes[0].turn,pull=790
  const back=t<pull?mix(zoom,397,ease(t/pull)):397*(1-ease((t-pull)/(launch-pull)))
  const out=hermite(0,start,0,speed,690,clamp((t-700)/690))
  const r=ease(clamp((t-600)/790))
  return [out*Math.sign(turn),back,turn*r,-turn*.045*Math.sin(Math.PI*r),0,r]
 }
 function along(n,d,index){
  const a=n.a*Math.PI/180
  return [n.x-d*Math.sin(a),n.z+d*Math.cos(a),n.a,0,index,1]
 }
 if(t>=landing){
  const ms=6300-landing,s=clamp((t-landing)/ms)
  return along(nodes[3],zoom+(end-zoom)*(1-s)**(speed*ms/(end-zoom)),3)
 }
 const distance=start+(t-launch)*speed
 for(let i=1;i<=2;i++){
  const n=nodes[i],offset=distance-(i*D-(i-1)*loss-tangent)
  if(offset<0)return along(n,tangent-offset,i-1)
  if(offset<arc){
   const u=offset/arc,a=n.a*Math.PI/180
   const forward=radius*Math.sin(theta*u)-tangent
   const side=Math.sign(n.turn)*radius*(1-Math.cos(theta*u))
   const yaw=ease(u)
   return [n.x+forward*Math.sin(a)+side*Math.cos(a),
           n.z-forward*Math.cos(a)+side*Math.sin(a),
           n.a+n.turn*yaw,-Math.sign(n.turn)*3*Math.sin(Math.PI*u)**2,i,yaw]
  }
 }
 return along(nodes[3],3*D-2*loss-distance,2)
}
function travel(t){
 const [x,z,yaw,roll,i,r]=trajectory(t)
 if(t>1650&&site.parentNode!==arrive){mount(arrive)}
 site.style.visibility=(i===0&&r<.95||i===2&&r>.35||i===3)?'visible':'hidden'
 camera(x,z,yaw,roll)
}

export function begin(intro,kind){
 boot.hidden=!intro
 boot.style.opacity='1'
 site.append(boot)
 construct(intro,kind)
 fly(0,intro)
}
export function dispose(){
 boot.hidden=true
 document.body.append(boot)
 site.removeAttribute('style')
 world.replaceChildren()
 nodes=[];stage=arrive=null
 canvas.hidden=surface.hidden=true
}
export {fly}
