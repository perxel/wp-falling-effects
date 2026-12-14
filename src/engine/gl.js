// WebGL renderer: one instanced draw call. WebGL2 natively, WebGL1 with
// ANGLE_instanced_arrays. GLSL ES 1.00 works in both.
import { W, H } from './atlas.js';
import { STRIDE } from './particles.js';

const VS = `
attribute vec2 aC;attribute vec4 aA,aB,aT,aS,aD;
uniform vec2 uRes,uVel;
uniform float uFall,uWind,uSwayT,uTumbleT,uSpinT,uSizeMin,uSizeMax,uOpMin,uOpMax,uDepth,uSoft,uSway,uTumble,uStreak;
varying vec2 vUV;varying vec3 vTint;varying float vA,vBias,vCol,vShade;
vec2 rot(vec2 p,float a){float c=cos(a),s=sin(a);return vec2(c*p.x-s*p.y,s*p.x+c*p.y);}
void main(){
float d=aA.z,df=mix(1.-uDepth,1.,d);
float sz=mix(uSizeMin,uSizeMax,clamp(d*uDepth+aB.z*(1.-uDepth),0.,1.));
float m=uSizeMax*1.5;vec2 R=uRes+2.*m;
float y=mod(aA.y*R.y+uFall*mix(.7,1.3,aB.w)*df,R.y)-m;
float x=mod(aA.x*R.x+uWind*df+uSway*aS.y*df*sin(uSwayT*6.2832*(.7+.6*aA.w)+aS.x),R.x)-m;
vec2 P=vec2(x,y);
P+=aD.xy;
float t=uTumbleT*aS.w+aS.x,c=cos(t);
vec2 p=rot(aC*sz,-aS.z);p.x*=mix(1.,c,uTumble);p=rot(rot(p,aS.z),uSpinT*(aA.w*2.-1.)+aS.x*3.);
p*=aD.z;
float k=0.;
if(uStreak>0.){vec2 v=vec2(uVel.x*df,uVel.y*mix(.7,1.3,aB.w)*df);float l=length(v);if(l>1.){vec2 q=v/l;k=uStreak*clamp(l/110.,0.,3.);p+=q*dot(p,q)*k;}}
P+=p;
gl_Position=vec4(P/uRes*vec2(2.,-2.)+vec2(-1.,1.),0.,1.);
vUV=(vec2(mod(aB.x,8.),floor(aB.x/8.))+aC+.5)*vec2(.125,.25);
vTint=aT.rgb;vCol=aB.y;
vA=mix(uOpMin,uOpMax,aT.w)*mix(.55,1.,df)/(1.+k*.4);
vA*=aD.w;
vBias=uSoft*smoothstep(.65,1.,d)*3.;
vShade=mix(1.,(.6+.4*abs(c))*(c<0.?.85:1.),uTumble);
}`;

const FS = `precision mediump float;
uniform sampler2D uTex;uniform vec3 uEdgeC;uniform float uEdge;
varying vec2 vUV;varying vec3 vTint;varying float vA,vBias,vCol,vShade;
void main(){vec4 t=texture2D(uTex,vUV,vBias),o;
if(vCol>.5)o=vec4(t.rgb*vShade,t.a);
else{float f=t.r,e=t.g*uEdge*(1.-f),a=f+e;o=vec4((vTint*t.b*vShade*f+uEdgeC*e)/max(a,.001)*a,a);}
gl_FragColor=o*vA;}`;

const UNIFORMS = 'uRes uFall uWind uSwayT uTumbleT uSpinT uSizeMin uSizeMax uOpMin uOpMax uDepth uSoft uSway uTumble uEdgeC uEdge uVel uStreak'.split(' ');

export function create(canvas) {
	const opts = { alpha: true, premultipliedAlpha: true, antialias: false, depth: false, stencil: false, powerPreference: 'low-power' };
	let gl = canvas.getContext('webgl2', opts);
	let inst;
	if (gl) {
		inst = { div: (l, d) => gl.vertexAttribDivisor(l, d), draw: (n) => gl.drawArraysInstanced(gl.TRIANGLES, 0, 6, n) };
	} else {
		gl = canvas.getContext('webgl', opts);
		const ext = gl && gl.getExtension('ANGLE_instanced_arrays');
		if (!ext) return null;
		inst = { div: (l, d) => ext.vertexAttribDivisorANGLE(l, d), draw: (n) => ext.drawArraysInstancedANGLE(gl.TRIANGLES, 0, 6, n) };
	}

	const sh = (type, src) => {
		const s = gl.createShader(type);
		gl.shaderSource(s, src);
		gl.compileShader(s);
		return s;
	};
	const prog = gl.createProgram();
	gl.attachShader(prog, sh(gl.VERTEX_SHADER, VS));
	gl.attachShader(prog, sh(gl.FRAGMENT_SHADER, FS));
	gl.linkProgram(prog);
	if (!gl.getProgramParameter(prog, gl.LINK_STATUS)) return null;
	gl.useProgram(prog);

	const u = {};
	for (const n of UNIFORMS) u[n] = gl.getUniformLocation(prog, n);

	const quad = gl.createBuffer();
	gl.bindBuffer(gl.ARRAY_BUFFER, quad);
	gl.bufferData(gl.ARRAY_BUFFER, new Float32Array([-0.5, -0.5, 0.5, -0.5, -0.5, 0.5, -0.5, 0.5, 0.5, -0.5, 0.5, 0.5]), gl.STATIC_DRAW);
	const lc = gl.getAttribLocation(prog, 'aC');
	gl.enableVertexAttribArray(lc);
	gl.vertexAttribPointer(lc, 2, gl.FLOAT, false, 0, 0);

	const buf = gl.createBuffer();
	gl.bindBuffer(gl.ARRAY_BUFFER, buf);
	['aA', 'aB', 'aT', 'aS'].forEach((n, i) => {
		const l = gl.getAttribLocation(prog, n);
		gl.enableVertexAttribArray(l);
		gl.vertexAttribPointer(l, 4, gl.FLOAT, false, STRIDE * 4, i * 16);
		inst.div(l, 1);
	});

	// Per-flake cursor state (offset x, y, scale, alpha), rewritten while the cursor acts.
	const dyn = gl.createBuffer();
	const ld = gl.getAttribLocation(prog, 'aD');
	gl.bindBuffer(gl.ARRAY_BUFFER, dyn);
	gl.enableVertexAttribArray(ld);
	gl.vertexAttribPointer(ld, 4, gl.FLOAT, false, 0, 0);
	inst.div(ld, 1);

	const tex = gl.createTexture();
	gl.bindTexture(gl.TEXTURE_2D, tex);
	gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.LINEAR_MIPMAP_LINEAR);
	gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MAG_FILTER, gl.LINEAR);
	gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_S, gl.CLAMP_TO_EDGE);
	gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_T, gl.CLAMP_TO_EDGE);

	gl.enable(gl.BLEND);
	gl.blendFunc(gl.ONE, gl.ONE_MINUS_SRC_ALPHA);
	gl.clearColor(0, 0, 0, 0);

	return {
		kind: gl instanceof window.WebGLRenderingContext ? 'webgl1' : 'webgl2',
		atlas(data) {
			gl.bindTexture(gl.TEXTURE_2D, tex);
			gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, W, H, 0, gl.RGBA, gl.UNSIGNED_BYTE, data);
			gl.generateMipmap(gl.TEXTURE_2D);
		},
		instances(arr) {
			gl.bindBuffer(gl.ARRAY_BUFFER, buf);
			gl.bufferData(gl.ARRAY_BUFFER, arr, gl.STATIC_DRAW);
		},
		dynamic(arr, whole) {
			gl.bindBuffer(gl.ARRAY_BUFFER, dyn);
			if (whole) gl.bufferData(gl.ARRAY_BUFFER, arr, gl.DYNAMIC_DRAW);
			else gl.bufferSubData(gl.ARRAY_BUFFER, 0, arr);
		},
		frame(v, n) {
			gl.viewport(0, 0, canvas.width, canvas.height);
			gl.clear(gl.COLOR_BUFFER_BIT);
			for (const k in v) {
				const x = v[k];
				if (!u[k]) continue;
				if (x.length === 3) gl.uniform3fv(u[k], x);
				else if (x.length === 2) gl.uniform2fv(u[k], x);
				else gl.uniform1f(u[k], x);
			}
			if (n > 0) inst.draw(n);
		},
		lost: () => gl.isContextLost(),
	};
}
