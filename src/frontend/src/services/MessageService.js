import { ErrorHandler } from "@/Helpers/ErrorHandler.js"
import { Paginator } from "@/Helpers/Paginator.js"
import ConnectionGroupsRepository from "@/repositories/ConnectionGroupsRepository.js"
import ConnectionTypeRepository from "@/repositories/ConnectionTypeRepository.js"
import MessageRepository from "@/repositories/MessageRepository.js"
import { resources } from "@/resources.js"
import { EventBus } from "@/shared/eventbus.js"

export class MessageService {
  constructor() {
    this.repository = MessageRepository
    this.connectionGroupRepository = ConnectionGroupsRepository
    this.connectionTypeRepository = ConnectionTypeRepository

    this.sms = {
      id: null,
      number: null,
      date: null,
      message: null,
      total: 0,
      owner: null,
    }
    this.numberList = []
    this.list = []
    this.resultList = [] //used
    this.receiverList = [] //used
    this.paginator = new Paginator(resources.messages.list)
  }

  // Searching narrows the same paginated conversation list, so the term travels
  // as a query parameter and page navigation keeps it.
  search(term) {
    EventBus.$emit("loadPage", this.paginator, { term: term })
  }

  showAll() {
    EventBus.$emit("loadPage", this.paginator, {})
  }

  updateList(smsList) {
    this.numberList = smsList.map((sms) => {
      let smsObj = {
        id: sms.id,
        number: sms.receiver,
        date: sms.created_at,
        message: sms.body,
        owner: "",
        total: 0,
      }
      if (sms.address !== null) {
        smsObj.owner = sms.address.owner
      }
      if ("total" in sms) {
        smsObj.total = sms.total
      }
      return smsObj
    })
    return this.numberList
  }

  addReceiver(receiverToAdd) {
    const searchForReeciver = this.receiverList.filter(function (receiver) {
      return (
        (receiverToAdd.stored && receiver.id === receiverToAdd.id) ||
        (!receiverToAdd.stored && receiver.phone === receiverToAdd.phone)
      )
    })

    if (searchForReeciver.length === 0) {
      this.receiverList.push(receiverToAdd)
    }
  }

  addConnectionGroupReceiver(receiverToAdd) {
    this.receiverList = [receiverToAdd]
  }

  removeReceiver(receiverToRemove) {
    this.receiverList = this.receiverList.filter(function (receiver) {
      return receiverToRemove.display !== receiver.display
    })
  }

  async getList(personId) {
    try {
      let response = await this.repository.list("list", personId)
      if (response.status === 200) {
        if (personId !== null) {
          return response.data.data
        }
        return this.updateList(response.data.data)
      } else {
        return new ErrorHandler(response.error, "http", response.status)
      }
    } catch (e) {
      return new ErrorHandler(e, "http")
    }
  }

  async getDetail(phone) {
    try {
      let response = await this.repository.detail(phone)
      if (response.status === 200) {
        this.list = response.data.data
        return this.list
      } else {
        return new ErrorHandler(response.error, "http", response.status)
      }
    } catch (e) {
      return new ErrorHandler(e, "http")
    }
  }

  async sendMaintenanceSms(maintenanceData) {
    return this.sendSingle({
      person_id: maintenanceData.assigned.id,
      message:
        maintenanceData.description +
        "\n Amount : " +
        maintenanceData.amount +
        "\n Due Date " +
        maintenanceData.dueDate,
      senderId: maintenanceData.creator,
    })
  }

  async sendToNumber(type, message, phone, senderId) {
    return this.sendSingle({
      type: type,
      message: message,
      phone: phone,
      senderId: senderId,
    })
  }

  async sendToPerson(message, personId, senderId) {
    return this.sendSingle({
      message: message,
      person_id: personId,
      senderId: senderId,
    })
  }

  async sendSingle(payload) {
    try {
      return await this.repository.send(payload, "single")
    } catch (e) {
      const errorMessage = e.response?.data?.message || e.message
      throw new ErrorHandler(errorMessage, "http", e.response?.status)
    }
  }

  async sendBulk(type, message, senderId, miniGrid) {
    let receivers
    if (type === "person") {
      receivers = this.receiverList
        .filter((receiver) => receiver.phone != null)
        .map(function (receiver) {
          return receiver.phone
        })
    } else if (type === "group" || type === "type") {
      receivers = this.receiverList
    } else if (type === "all") {
      receivers = []
    }

    let sendSmsPM = {
      type: type,
      miniGrid: miniGrid,
      receivers: receivers,
      message: message,
      senderId: senderId,
    }
    this.resetLists()
    try {
      const response = await this.repository.send(sendSmsPM, "bulk")
      return response.data.data
    } catch (e) {
      const errorMessage = e.response?.data?.message || e.message
      throw new ErrorHandler(errorMessage, "http", e.response?.status)
    }
  }

  async connectionGroupList() {
    try {
      const { data, status } = await this.connectionGroupRepository.list()
      return status === 200
        ? this.fetchGroupsSearchResult(data.data)
        : new ErrorHandler(
            "Get connection groups ended with " + status,
            "http",
            status,
          )
    } catch (e) {
      return new ErrorHandler(e, "http")
    }
  }

  async connectionTypeList() {
    try {
      const { data, status } = await this.connectionTypeRepository.list()
      return status === 200
        ? this.fetchGroupsSearchResult(data.data)
        : new ErrorHandler(
            "Get connection groups ended with " + status,
            "http",
            status,
          )
    } catch (e) {
      return new ErrorHandler(e, "http")
    }
  }

  async searchPerson(term) {
    try {
      const { data, status } = await this.repository.search(term)
      return status === 200
        ? this.fetchSearchResult(data.data)
        : new ErrorHandler(
            "Sms resulted with status code " + status,
            "http",
            status,
          )
    } catch (e) {
      return new ErrorHandler(e, "http")
    }
  }

  fetchSearchResult(searchedList) {
    this.resultList = searchedList.map(function (person) {
      return {
        id: person.id,
        phone: person.phone,
        display: person.display,
      }
    })
  }

  fetchGroupsSearchResult(searchedList) {
    this.resultList = searchedList.map(function (connectionGroups) {
      return {
        id: connectionGroups.id,
        display: connectionGroups.name,
      }
    })
  }

  resetLists() {
    this.resultList = []
    this.receiverList = []
  }
}
