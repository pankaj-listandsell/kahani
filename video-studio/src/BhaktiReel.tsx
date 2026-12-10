import React from 'react';
import {
  AbsoluteFill,
  Audio,
  CalculateMetadataFunction,
  Sequence,
  interpolate,
  spring,
  staticFile,
  useCurrentFrame,
  useVideoConfig,
} from 'remotion';
import {loadFont as loadRozha} from '@remotion/google-fonts/RozhaOne';
import {loadFont as loadHind} from '@remotion/google-fonts/Hind';
import {loadFont as loadShrikhand} from '@remotion/google-fonts/Shrikhand';
import {loadFont as loadHindVadodara} from '@remotion/google-fonts/HindVadodara';
import {DEITY_LOOK, DeityKey, DeityLook} from './deities';
import {Clouds, Diya, Halo, Mountains, Petals, Sky, Sun} from './Scenery';

// Hindi: Rozha One + Hind (Devanagari) · Gujarati: Shrikhand + Hind Vadodara (ગુજરાતી)
const FONTS = {
  hindi: {
    title: loadRozha('normal', {weights: ['400'], subsets: ['devanagari', 'latin']}).fontFamily,
    body: loadHind('normal', {weights: ['600', '700'], subsets: ['devanagari', 'latin']}).fontFamily,
  },
  gujarati: {
    title: loadShrikhand('normal', {weights: ['400'], subsets: ['gujarati', 'latin']}).fontFamily,
    body: loadHindVadodara('normal', {weights: ['600', '700'], subsets: ['gujarati', 'latin']}).fontFamily,
  },
};

export const FPS = 30;

/**
 * Laravel (RenderVectorVideoJob) props.json se bhejta hai. Saari files `public/` ke andar (staticFile).
 * voice: EK hi WAV (intro + shlok + outro), starts = har hisse ka shuru (sec) — Remotion use kaat kar
 * alag-alag samay par bajata hai, taaki beech me udaan / card ke liye jagah rahe.
 */
export type ReelProps = {
  language: 'hindi' | 'gujarati';
  deity: DeityKey;
  title: string;
  subtitle: string;
  verseLabel: string;
  lines: string[];
  outroTop: string;
  outroMain: string;
  closing: string;
  voice: null | {src: string; seconds: number; starts: number[]};
  music: string | null;
};

export const defaultProps: ReelProps = {
  language: 'hindi',
  deity: 'hanuman',
  title: 'जय श्री हनुमान',
  subtitle: '॥ मंगलवार विशेष ॥',
  verseLabel: '॥ दोहा ॥',
  lines: ['बुद्धिहीन तनु जानिके, सुमिरौं पवन-कुमार ।', 'बल बुधि बिद्या देहु मोहिं, हरहु कलेस बिकार ॥'],
  outroTop: 'हर मंगलवार',
  outroMain: 'हनुमान चालीसा का पाठ करें',
  closing: '॥ जय बजरंगबली ॥',
  voice: {src: 'demo/voice.wav', seconds: 17.12, starts: [0, 3.304, 11.672]},
  music: null,
};

type Seg = {from: number; to: number};

/** Awaaz ke 3 hisse (sec). Awaaz na ho to andaaze ki lambai. */
const segments = (p: ReelProps): Seg[] => {
  const v = p.voice;
  if (!v || v.starts.length < 3) {
    return [
      {from: 0, to: 2.5},
      {from: 0, to: 8},
      {from: 0, to: 5},
    ];
  }
  const [a, b, c] = v.starts;
  return [
    {from: a, to: b},
    {from: b, to: c},
    {from: c, to: v.seconds},
  ];
};

/**
 * Poori timeline (frames) — awaaz ki lambai se:
 *   intro (suraj + title + v1) → udaan → shlok card (v2, har line apni baari par chamakti) → outro (v3, diye, phool)
 */
export const timeline = (p: ReelProps) => {
  const s = segments(p).map((x) => Math.max(1, Math.round((x.to - x.from) * FPS)));
  const v1 = 40;
  const fly = Math.max(115, v1 + s[0] - 10);
  const card = fly + 75;
  const v2 = card + 10;
  const lens = p.lines.map((l) => Math.max(1, l.length));
  const sum = lens.reduce((x, y) => x + y, 0);
  let acc = 0;
  const lineAt = lens.map((l) => {
    const at = v2 + Math.round((s[1] * acc) / sum);
    acc += l;
    return at;
  });
  const cardOut = v2 + s[1] + 20;
  const outro = cardOut + 15;
  const v3 = outro + 15;
  const total = v3 + s[2] + 75;
  return {v1, fly, card, v2, lineAt, cardOut, outro, v3, total, frames: s};
};

export const calculateMetadata: CalculateMetadataFunction<ReelProps> = ({props}) => ({
  durationInFrames: timeline(props).total,
});

const clamp = {extrapolateLeft: 'clamp', extrapolateRight: 'clamp'} as const;

// Hanuman ji ka box: 600×900 viewBox × 1.15
const H = {w: 690, h: 1035, left: 195, top: 430};
const HEAD = {x: 540, y: 720};

/** Lambe text ke liye font chhota — ek line me fit rahe */
const fit = (text: string, base: number, maxChars: number) => (text.length > maxChars ? Math.round((base * maxChars) / text.length) : base);

const Title: React.FC<{title: string; subtitle: string; font: {title: string; body: string}}> = ({title, subtitle, font}) => {
  const f = useCurrentFrame();
  const {fps} = useVideoConfig();
  const s = spring({frame: f - 12, fps, config: {damping: 11}});
  const sub = spring({frame: f - 40, fps, config: {damping: 14}});
  const shine = interpolate(f % 120, [0, 60], [-120, 220], clamp);
  return (
    <div style={{position: 'absolute', top: 150, width: '100%', textAlign: 'center'}}>
      <div
        style={{
          fontFamily: font.title,
          fontSize: fit(title, 150, 14),
          lineHeight: 1.25,
          transform: `scale(${s})`,
          opacity: s,
          backgroundImage: `linear-gradient(100deg, #FFD34D 0%, #FFF7D6 ${shine - 20}%, #FFFFFF ${shine}%, #FFF7D6 ${shine + 20}%, #FFB020 100%)`,
          WebkitBackgroundClip: 'text',
          backgroundClip: 'text',
          color: 'transparent',
          filter: 'drop-shadow(0 6px 0 #7A1E0B) drop-shadow(0 0 28px rgba(255,180,40,0.75))',
        }}
      >
        {title}
      </div>
      {subtitle && (
        <div
          style={{
            display: 'inline-block',
            marginTop: 8,
            padding: '8px 36px',
            borderRadius: 999,
            background: 'rgba(122,30,11,0.85)',
            border: '3px solid #F6C443',
            color: '#FFF4D6',
            fontFamily: font.body,
            fontWeight: 700,
            fontSize: fit(subtitle, 44, 26),
            transform: `translateY(${(1 - sub) * 40}px)`,
            opacity: sub,
          }}
        >
          {subtitle}
        </div>
      )}
    </div>
  );
};

const Card: React.FC<{enter: number; exit?: number; look: DeityLook; children: React.ReactNode}> = ({enter, exit, look, children}) => {
  const f = useCurrentFrame();
  const {fps} = useVideoConfig();
  const inP = spring({frame: f - enter, fps, config: {damping: 15}});
  const outP = exit ? interpolate(f, [exit, exit + 15], [0, 1], clamp) : 0;
  if (f < enter || outP >= 1) return null;
  return (
    <div
      style={{
        position: 'absolute',
        left: 60,
        right: 60,
        top: 1490,
        padding: '30px 40px 36px',
        borderRadius: 40,
        background: `linear-gradient(180deg, ${look.card[0]}, ${look.card[1]})`,
        border: `5px solid ${look.accent}`,
        boxShadow: '0 0 0 8px rgba(246,196,67,0.25), 0 20px 50px rgba(0,0,0,0.45)',
        textAlign: 'center',
        transform: `translateY(${(1 - inP) * 380 + outP * 60}px)`,
        opacity: inP * (1 - outP),
      }}
    >
      {children}
    </div>
  );
};

const Line: React.FC<{at: number; activeUntil: number; font: string; size: number; children: React.ReactNode}> = ({at, activeUntil, font, size, children}) => {
  const f = useCurrentFrame();
  const {fps} = useVideoConfig();
  const p = spring({frame: f - at, fps, config: {damping: 16}});
  const active = f >= at && f < activeUntil;
  return (
    <div
      style={{
        fontFamily: font,
        fontWeight: 700,
        fontSize: size,
        lineHeight: 1.45,
        color: active ? '#FFD34D' : '#FFF4D6',
        textShadow: active ? '0 0 18px rgba(255,200,60,0.6)' : 'none',
        opacity: p,
        transform: `translateY(${(1 - p) * 30}px)`,
      }}
    >
      {children}
    </div>
  );
};

export const BhaktiReel: React.FC<ReelProps> = (props) => {
  const f = useCurrentFrame();
  const {fps} = useVideoConfig();
  const T = timeline(props);
  const font = FONTS[props.language] ?? FONTS.hindi;
  const seg = segments(props);

  const look = DEITY_LOOK[props.deity] ?? DEITY_LOOK.hanuman;
  const Deity = look.Component;
  const fly = look.entry === 'fly';

  // fly: upar-daayein se chhote → bade, jhuke hue → seedhe · appear: neeche se roshni me ubharna
  const fp = spring({frame: f - T.fly, fps, durationInFrames: 70, config: {damping: 14}});
  const flying = f < T.fly ? 1 : 1 - fp;
  const hx = fly ? flying * 720 : 0;
  const hy = fly ? flying * -1000 : flying * 220;
  const hs = fly ? 0.3 + 0.7 * (1 - flying) : 0.75 + 0.25 * (1 - flying);
  const hr = fly ? flying * -28 : 0;
  const hOp = fly ? 1 : interpolate(1 - flying, [0, 0.5], [0, 1], clamp);
  // Prakat hone ki roshni (appear)
  const burst = fly ? 0 : interpolate(f, [T.fly, T.fly + 18, T.fly + 60], [0, 1, 0], clamp);

  const haloOp = interpolate(f, [T.fly + 70, T.fly + 110], [0, 1], clamp);
  const land = interpolate(f, [T.fly + 63, T.fly + 100], [0, 1], clamp);
  const camera = interpolate(f, [0, T.total], [1, 1.06]);
  const fadeOut = interpolate(f, [T.total - 12, T.total], [0, 1], clamp);
  const pulse = 1 + Math.sin(f / 7) * 0.04;
  const lineSize = Math.min(50, ...props.lines.map((l) => fit(l, 50, 42)));

  return (
    <AbsoluteFill style={{backgroundColor: '#120830', overflow: 'hidden'}}>
      <AbsoluteFill style={{transform: `scale(${camera})`, transformOrigin: '50% 40%'}}>
        <Sky p={look.sky} />
        <Sun y={HEAD.y} moon={look.moon} />
        <Clouds />
        <Mountains />
        <Halo cx={HEAD.x} cy={HEAD.y} opacity={haloOp} />

        {/* Utarne par dhool/roshni ka chhalla */}
        {land > 0 && land < 1 && (
          <div
            style={{
              position: 'absolute',
              left: 540 - 300 * land,
              top: 1440 - 60 * land,
              width: 600 * land,
              height: 120 * land,
              borderRadius: '50%',
              border: `${10 * (1 - land)}px solid rgba(255,230,150,${1 - land})`,
            }}
          />
        )}

        {/* Udaan ki hawa ki lakeeren */}
        {burst > 0 && (
          <div
            style={{
              position: 'absolute',
              left: HEAD.x - 520,
              top: HEAD.y - 300,
              width: 1040,
              height: 1040,
              borderRadius: '50%',
              background: 'radial-gradient(circle, rgba(255,250,220,0.95) 0%, rgba(255,220,120,0.5) 35%, rgba(255,200,80,0) 70%)',
              opacity: burst,
            }}
          />
        )}

        {fly && flying > 0.08 && flying < 0.97 && f >= T.fly && (
          <svg width="1080" height="1920" style={{position: 'absolute'}}>
            {[0, 1, 2, 3, 4].map((i) => {
              const x = 540 + hx + 120 + i * 40;
              const y = 760 + hy - 120 - i * 70;
              return <line key={i} x1={x} y1={y} x2={x + 220} y2={y - 300} stroke="#FFF7D6" strokeWidth={6} strokeLinecap="round" opacity={0.6 * flying} />;
            })}
          </svg>
        )}

        {f >= T.fly && (
          <div
            style={{
              position: 'absolute',
              left: H.left,
              top: H.top,
              width: H.w,
              height: H.h,
              transform: `translate(${hx}px, ${hy}px) scale(${hs}) rotate(${hr}deg)`,
              transformOrigin: '50% 60%',
              filter: 'drop-shadow(0 16px 24px rgba(40,5,20,0.45))',
              opacity: hOp,
            }}
          >
            <Deity flying={flying} />
          </div>
        )}

        <Diya x={130} y={1430} appear={T.outro} />
        <Diya x={950} y={1430} appear={T.outro + 8} />
        <Petals start={T.outro} />
      </AbsoluteFill>

      <Title title={props.title} subtitle={props.subtitle} font={font} />

      <Card enter={T.card} exit={T.cardOut} look={look}>
        <div style={{fontFamily: font.body, fontWeight: 700, fontSize: 40, color: look.accent, marginBottom: 8}}>{props.verseLabel}</div>
        {props.lines.map((l, i) => (
          <Line key={i} at={T.lineAt[i]} activeUntil={T.lineAt[i + 1] ?? T.cardOut} font={font.body} size={lineSize}>
            {l}
          </Line>
        ))}
      </Card>

      <Card enter={T.outro} look={look}>
        <div style={{fontFamily: font.body, fontWeight: 700, fontSize: 50, color: '#FFF4D6', lineHeight: 1.4}}>
          {props.outroTop}
          <br />
          <span style={{color: '#FFD34D', fontSize: fit(props.outroMain, 50, 30)}}>{props.outroMain}</span>
        </div>
        <div
          style={{
            fontFamily: font.title,
            fontSize: fit(props.closing, 70, 18),
            marginTop: 14,
            color: '#F6C443',
            transform: `scale(${f > T.v3 + 90 ? pulse : 1})`,
            textShadow: '0 0 24px rgba(255,200,60,0.7)',
          }}
        >
          {props.closing}
        </div>
      </Card>

      <AbsoluteFill style={{backgroundColor: '#000', opacity: fadeOut}} />

      {/* ---------- Awaaz: ek WAV ke 3 tukde apne-apne samay par ---------- */}
      {props.music && (
        <Audio
          src={staticFile(props.music)}
          loop
          volume={(fr) => interpolate(fr, [0, 30, T.total - 30, T.total], [0, 0.2, 0.2, 0], clamp)}
        />
      )}
      <Sequence from={12}>
        <Audio src={staticFile('ding.wav')} volume={0.5} />
      </Sequence>
      <Sequence from={T.outro}>
        <Audio src={staticFile('ding.wav')} volume={0.45} />
      </Sequence>
      {props.voice &&
        [T.v1, T.v2, T.v3].map((at, i) => (
          <Sequence key={i} from={at}>
            <Audio
              src={staticFile(props.voice!.src)}
              trimBefore={Math.round(seg[i].from * FPS)}
              trimAfter={Math.round(seg[i].to * FPS)}
            />
          </Sequence>
        ))}
    </AbsoluteFill>
  );
};
