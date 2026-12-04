import { legacyCategoryText, legacyMessageBodies, legacyProductNames, legacyThreadSubjects } from './legacyDemo'
import * as mock from './mock'
import type { Category, Order, Product, Thread } from '../types'

interface DemoContent {
  categories: Category[]
  products: Product[]
  orders: Order[]
  threads: Thread[]
}

const categoryById = new Map(mock.categories.map(category => [category.id, category]))
const productNameById = new Map(mock.products.map(product => [product.id, product.name]))
const threadById = new Map(mock.threads.map(thread => [thread.id, thread]))
const messageBodyById = new Map(mock.threads.flatMap(thread => thread.messages.map(message => [message.id, message.body] as const)))

function localizeProductName(id: string, name: string) {
  return name === legacyProductNames[id] ? productNameById.get(id) ?? name : name
}

/** Chuyển các giá trị mẫu gốc sang tiếng Việt, giữ dữ liệu đã chỉnh sửa. */
export function migrateVietnamese(data: DemoContent): DemoContent {
  return {
    categories: data.categories.map(category => {
      const legacy = legacyCategoryText[category.id]
      const localized = categoryById.get(category.id)
      if (!legacy || !localized) return category
      return {
        ...category,
        name: category.name === legacy.name ? localized.name : category.name,
        description: category.description === legacy.description ? localized.description : category.description,
      }
    }),
    products: data.products.map(product => ({ ...product, name: localizeProductName(product.id, product.name) })),
    orders: data.orders.map(order => ({
      ...order,
      items: order.items.map(item => ({ ...item, name: localizeProductName(item.productId, item.name) })),
    })),
    threads: data.threads.map(thread => ({
      ...thread,
      subject: thread.subject === legacyThreadSubjects[thread.id] ? threadById.get(thread.id)?.subject ?? thread.subject : thread.subject,
      messages: thread.messages.map(message => ({
        ...message,
        body: message.body === legacyMessageBodies[message.id] ? messageBodyById.get(message.id) ?? message.body : message.body,
      })),
    })),
  }
}
