import type { ImgHTMLAttributes } from 'react';

/**
 * The La Medalla High School seal.
 */
export default function AppLogoIcon({
    alt = 'La Medalla High School seal',
    ...props
}: ImgHTMLAttributes<HTMLImageElement>) {
    return <img src="/images/la-medalla-logo.png" alt={alt} {...props} />;
}
