export class ErrorHandler {
  constructor(_message, _type, _status_code) {
    this.exception = {
      message: _message,
      type: _type,
      status_code: _status_code,
    }
    this.throwException()
  }

  throwException() {
    throw this.exception
  }
}

// Shape of a failed request as forms consume it: `errors` holds Laravel's
// per-field validation messages so they can be shown under each input.
export function toRequestError(error) {
  return {
    message: error.response?.data?.message || error.message,
    errors: error.response?.data?.errors || {},
  }
}
