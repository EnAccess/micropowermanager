import { toRequestError } from "@/Helpers/ErrorHandler.js"
import { Paginator } from "@/Helpers/Paginator.js"
import AddressRepository from "@/repositories/AddressRepository.js"
import { resources } from "@/resources.js"

export class Address {
  fromJson(data) {
    let item = data
    this.id = item.id
    this.email = item.email
    this.phone = item.phone
    this.street = item.street !== null ? item.street : "-"
    this.city = item.city !== null ? item.city.name : "-"
    this.city_id = item.city_id
    this.primary = Boolean(item.is_primary)
    this.created_at = item.created_at
    return this
  }
}

export class Addresses {
  constructor(personId) {
    this.repository = AddressRepository
    this.list = []
    this.personId = personId
    this.paginator = new Paginator(
      resources.person.addresses + personId + "/addresses",
    )
  }

  updateList(data) {
    this.list = []
    for (let t in data) {
      let address = new Address()
      address.fromJson(data[t])
      this.list.push(address)
    }
  }

  async saveAddress(address) {
    try {
      const response = address.id
        ? await this.repository.update(address, this.personId)
        : await this.repository.create(address, this.personId)
      const saved = new Address().fromJson(response.data.data)
      this.applySaved(saved)
      return saved
    } catch (e) {
      throw toRequestError(e)
    }
  }

  // The backend demotes the previous primary address, so the list must too.
  applySaved(saved) {
    const others = this.list
      .filter((item) => item.id !== saved.id)
      .map((item) => {
        if (saved.primary) item.primary = false
        return item
      })
    const index = this.list.findIndex((item) => item.id === saved.id)
    if (index === -1) {
      this.list = [...others, saved]
      return
    }
    others.splice(index, 0, saved)
    this.list = others
  }

  async deleteAddress(addressId) {
    try {
      await this.repository.delete(this.personId, addressId)
      this.list = this.list.filter((item) => item.id !== addressId)
    } catch (e) {
      throw toRequestError(e)
    }
  }
}
