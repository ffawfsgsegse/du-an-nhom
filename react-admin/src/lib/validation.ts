import type { FormEvent } from 'react'
import { number } from './format'

function fieldFrom(event: FormEvent) {
  const field = event.target
  if (field instanceof HTMLInputElement || field instanceof HTMLSelectElement || field instanceof HTMLTextAreaElement) return field
}

export function localizeValidation(event: FormEvent) {
  const field = fieldFrom(event)
  if (!field || field.validity.customError) return
  const state = field.validity
  let message = 'Vui lòng kiểm tra giá trị đã nhập.'

  if (state.badInput) message = 'Vui lòng nhập một giá trị hợp lệ.'
  else if (state.valueMissing) message = field instanceof HTMLSelectElement ? 'Vui lòng chọn một mục.' : 'Vui lòng điền trường này.'
  else if (state.typeMismatch && field instanceof HTMLInputElement && field.type === 'email') message = 'Vui lòng nhập địa chỉ email hợp lệ.'
  else if (state.tooShort && 'minLength' in field) message = `Vui lòng nhập ít nhất ${field.minLength} ký tự.`
  else if (state.tooLong && 'maxLength' in field) message = `Vui lòng nhập tối đa ${field.maxLength} ký tự.`
  else if (field instanceof HTMLInputElement && state.rangeUnderflow) message = `Vui lòng nhập giá trị từ ${number(Number(field.min))} trở lên.`
  else if (field instanceof HTMLInputElement && state.rangeOverflow) message = `Vui lòng nhập giá trị không quá ${number(Number(field.max))}.`
  else if (field instanceof HTMLInputElement && state.stepMismatch) message = field.step === '1'
    ? 'Vui lòng nhập số nguyên.'
    : `Vui lòng nhập giá trị theo bước ${number(Number(field.step))}.`

  field.setCustomValidity(message)
}

export function clearValidation(event: FormEvent) {
  fieldFrom(event)?.setCustomValidity('')
}
