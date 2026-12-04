import { Package } from 'lucide-react'
import { useState } from 'react'
import { demoImageUrl } from '../../lib/phpHost'

export function ProductThumb({ image, size = 38 }: { image?: string; size?: number }) {
  const [failedImage, setFailedImage] = useState<string>()
  return <span className="product-thumb" style={{ width: size, height: size }}>
    {image && image !== failedImage ? <img src={demoImageUrl(image)} alt="" width={size} height={size} loading="lazy" onError={() => setFailedImage(image)} /> : <Package size={Math.round(size * 0.42)} />}
  </span>
}
