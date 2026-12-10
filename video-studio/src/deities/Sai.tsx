import React from 'react';
import {BlessPalm, Eyes, LINE, Limb, useIdle} from './parts';

const SKIN = '#C98B5B';
const SKIN_D = '#A86B3E';
const ROBE = '#FFFDF7';
const ROBE_D = '#D6D3CB';
const BEARD = '#E7E5E4';

/** 🙏 Sai Baba — safed kafni, sir par bandha kapda (peeche latakta), safed daadhi, shaant aankhen, ashirwad */
export const Sai: React.FC = () => {
  const {f, blink, breathe, headTilt, sway, glow} = useIdle(5);
  const tail = Math.sin(f / 16) * 4;

  return (
    <svg viewBox="0 0 600 900" width="100%" height="100%" style={{overflow: 'visible'}}>
      {/* ---------- Sir ke kapde ki poonchh (peeche) ---------- */}
      <g transform={`rotate(${tail} 230 250)`}>
        <path d="M232 240 Q 170 300 176 420 L 214 424 Q 214 320 262 262 Z" fill={ROBE} stroke={LINE} strokeWidth={5} strokeLinejoin="round" />
        <path d="M206 300 Q 192 350 196 410" stroke={ROBE_D} strokeWidth={4} fill="none" />
      </g>

      {/* ---------- Pair ---------- */}
      <ellipse cx={258} cy={864} rx={38} ry={15} fill={SKIN} stroke={LINE} strokeWidth={4} />
      <ellipse cx={342} cy={864} rx={38} ry={15} fill={SKIN} stroke={LINE} strokeWidth={4} />

      {/* ---------- Kafni (lamba chola) ---------- */}
      <g transform={`translate(300 600) scale(1 ${breathe}) translate(-300 -600)`}>
        <path d="M210 362 Q300 326 390 362 Q 408 470 410 560 L 438 856 Q 300 874 162 856 L 190 560 Q 192 470 210 362Z" fill={ROBE} stroke={LINE} strokeWidth={5} strokeLinejoin="round" />
        {[
          'M262 420 Q 252 640 238 850', 'M338 420 Q 348 640 362 850', 'M300 470 L 300 860',
          'M232 560 Q 214 700 200 852', 'M368 560 Q 386 700 400 852',
        ].map((d) => (
          <path key={d} d={d} stroke={ROBE_D} strokeWidth={4} fill="none" strokeLinecap="round" />
        ))}
        <path d="M272 362 Q 300 400 328 362" stroke={ROBE_D} strokeWidth={5} fill="none" />
      </g>

      {/* ---------- Baayan haath (neeche) ---------- */}
      <Limb d="M222 392 Q 198 490 200 590" w={50} color={ROBE} />
      <path d="M180 570 L 222 582" stroke={ROBE_D} strokeWidth={4} />
      <circle cx={201} cy={612} r={24} fill={SKIN} stroke={LINE} strokeWidth={5} />
      <path d="M186 610 Q 201 620 216 610" stroke={SKIN_D} strokeWidth={3} fill="none" />

      {/* ---------- Ashirwad ---------- */}
      <Limb d="M378 394 L 446 470" w={50} color={ROBE} />
      <g transform={`rotate(${sway * 3} 446 470)`}>
        <Limb d="M446 470 L 460 404" w={36} color={SKIN} />
        <path d="M424 474 L 466 462" stroke={LINE} strokeWidth={4} />
        <BlessPalm x={462} y={364} skin={SKIN} inner="#E8B98E" glow={glow} />
      </g>

      {/* ---------- Sir ---------- */}
      <g transform={`rotate(${headTilt} 300 345)`}>
        <rect x={274} y={322} width={52} height={36} fill={SKIN} stroke={LINE} strokeWidth={5} />
        <ellipse cx={300} cy={260} rx={76} ry={82} fill={SKIN} stroke={LINE} strokeWidth={5} />
        {/* Daadhi + moonchh */}
        <path d="M226 262 Q 226 352 300 370 Q 374 352 374 262 Q 346 306 300 306 Q 254 306 226 262Z" fill={BEARD} stroke={LINE} strokeWidth={4} />
        {[250, 278, 322, 350].map((x) => (
          <path key={x} d={`M${x} ${312 + Math.abs(300 - x) * 0.1} q 4 18 0 30`} stroke="#C8C4BE" strokeWidth={3} fill="none" />
        ))}
        <path d="M262 300 Q 282 288 300 298 Q 318 288 338 300 Q 318 306 300 302 Q 282 306 262 300Z" fill={BEARD} stroke={LINE} strokeWidth={3} />
        <path d="M290 314 Q 300 320 310 314" stroke={LINE} strokeWidth={4} fill="none" strokeLinecap="round" />
        <Eyes y={258} dx={30} rx={15} ry={13} blink={blink} skin={SKIN} calm />
        <path d="M250 232 Q 268 226 286 232 M314 232 Q 332 226 350 232" stroke="#9CA3AF" strokeWidth={6} fill="none" strokeLinecap="round" />
        <path d="M300 266 L 296 286 Q 300 290 306 286" stroke={SKIN_D} strokeWidth={4} fill="none" strokeLinecap="round" />
        {/* Sir par bandha kapda */}
        <path d="M218 258 Q 212 160 300 154 Q 388 160 382 258 Q 360 214 300 212 Q 240 214 218 258Z" fill={ROBE} stroke={LINE} strokeWidth={5} strokeLinejoin="round" />
        <path d="M230 222 Q 300 196 372 226 M222 242 Q 300 214 378 246" stroke={ROBE_D} strokeWidth={4} fill="none" />
        <ellipse cx={226} cy={244} rx={22} ry={18} fill={ROBE} stroke={LINE} strokeWidth={4} />
      </g>
    </svg>
  );
};
