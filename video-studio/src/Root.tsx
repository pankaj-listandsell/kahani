import React from 'react';
import {Composition} from 'remotion';
import {BhaktiReel, FPS, calculateMetadata, defaultProps} from './BhaktiReel';

export const RemotionRoot: React.FC = () => (
  <Composition
    id="BhaktiReel"
    component={BhaktiReel}
    defaultProps={defaultProps}
    calculateMetadata={calculateMetadata}
    durationInFrames={720}
    fps={FPS}
    width={1080}
    height={1920}
  />
);
